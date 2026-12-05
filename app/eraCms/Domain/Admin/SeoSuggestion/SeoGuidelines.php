<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\AdminSectionContext;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** The installation's SEO Markdown: a versioned template and a private local override. */
class SeoGuidelines
{
    private const OVERRIDE = 'seo/seo.md';

    public function markdown(): string
    {
        $path = Storage::disk('local')->path(self::OVERRIDE);

        if (File::exists($path)) {
            return File::get($path);
        }

        $default = config('eraCms.admin.seo_suggestion.guidelines_path');
        $localized = dirname($default).'/'.pathinfo($default, PATHINFO_FILENAME).'.'.app()->getLocale().'.md';

        return File::get(File::exists($localized) ? $localized : $default);
    }

    public function defaultTone(): string
    {
        preg_match('/'.$this->headingPattern('default_tone_heading').'\R\s*([^\r\n#]+)/m', $this->withoutComments($this->markdown()), $match);
        $tone = trim($match[1] ?? '');

        return array_key_exists($tone, $this->tones()) ? $tone : (string) config('eraCms.admin.seo_suggestion.default_tone');
    }

    /**
     * What the organisation does: the body of the Activity section, comments removed; empty when
     * the section is missing or unfilled. The AI Placeholder Content writes about it.
     */
    public function activity(): string
    {
        preg_match('/'.$this->headingPattern('activity_heading').'#*\h*\R(.*?)(?=^#{1,2}\h|\z)/ms', $this->withoutComments($this->markdown()), $match);

        return trim($match[1] ?? '');
    }

    /** @return array<string, string> Tone identifiers and translation keys. */
    public function tones(): array
    {
        return config('eraCms.admin.seo_suggestion.tones');
    }

    /**
     * General sections plus only this Admin Section's instructions. Type headings may use
     * the section key, its model name (as in the template), or its configured title.
     */
    public function forSection(string $section): string
    {
        $types = [];
        foreach (AdminSectionConfig::sectionsWithSeoSuggestion() as $key) {
            $context = AdminSectionContext::forSection($key);
            foreach ([$key, $context?->modelName(), $context?->config->title()] as $name) {
                if ($name !== null) {
                    $types[mb_strtolower($name)][] = $key;
                }
            }
        }

        $included = true;
        $lines = [];
        foreach (preg_split('/\R/', $this->withoutComments($this->markdown())) as $line) {
            if (preg_match('/^##\h+(.+?)\h*#*\h*$/u', $line, $heading)) {
                $name = mb_strtolower(trim($heading[1]));
                $included = ! isset($types[$name]) || in_array($section, $types[$name], true);
            }
            if ($included) {
                $lines[] = $line;
            }
        }

        $markdown = trim(implode("\n", $lines));
        $body = preg_replace('/^\h*#{1,6}\h+.*$/m', '', $markdown);

        return trim($body) === '' ? '' : $markdown;
    }

    public function save(string $markdown): void
    {
        $limit = (int) config('eraCms.admin.seo_suggestion.guidelines_max_bytes');
        if (strlen($markdown) > $limit) {
            throw ValidationException::withMessages([
                'guidelines' => trans('admin.seo_suggestion.guidelines_too_large', ['max' => $limit]),
            ]);
        }

        $path = Storage::disk('local')->path(self::OVERRIDE);
        File::ensureDirectoryExists(dirname($path));
        File::replace($path, $markdown);
    }

    public function saveDefaultTone(string $tone): void
    {
        $markdown = $this->markdown();
        $pattern = '/('.$this->headingPattern('default_tone_heading').')\R.*?(?=^#{1,2}\h|\z)/ms';
        $markdown = preg_match($pattern, $markdown)
            ? preg_replace_callback($pattern, fn (array $match): string => $match[1]."\n\n".$tone."\n\n", $markdown, 1)
            : '## '.trans('admin.seo_suggestion.default_tone_heading')."\n\n".$tone."\n\n".$markdown;
        $this->save($markdown);
    }

    public function reset(): void
    {
        $path = Storage::disk('local')->path(self::OVERRIDE);
        if (File::exists($path) && ! File::delete($path)) {
            throw new RuntimeException('Could not remove the SEO guidelines override.');
        }
    }

    /** @return array{markdown: string, defaultTone: string, unfilled: bool, canEdit: bool, maxBytes: int, tones: array<string, string>} */
    public function settings(string $section): array
    {
        return [
            'markdown' => $this->markdown(),
            'defaultTone' => $this->defaultTone(),
            'unfilled' => $this->forSection($section) === '',
            'canEdit' => cmsUserHasRole('su'),
            'maxBytes' => (int) config('eraCms.admin.seo_suggestion.guidelines_max_bytes'),
            'tones' => $this->tones(),
        ];
    }

    /**
     * Recognize a saved heading even when another operator uses a different admin language.
     *
     * @param  string  $heading  A key of `admin.seo_suggestion` holding the heading's text.
     */
    private function headingPattern(string $heading): string
    {
        $headings = array_map(
            fn (string $locale): string => preg_quote(trans('admin.seo_suggestion.'.$heading, [], $locale), '/'),
            array_keys(config('app.locales')),
        );

        return '^##\\h+(?:'.implode('|', $headings).')\\h*';
    }

    private function withoutComments(string $markdown): string
    {
        return preg_replace('/<!--.*?(?:-->|\z)/s', '', $markdown);
    }
}
