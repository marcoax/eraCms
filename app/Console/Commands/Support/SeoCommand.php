<?php

namespace App\Console\Commands\Support;

use App\eraCms\Admin\Dictionary\SeoLanguageStatus;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionSection;
use App\eraCms\SeoTools\PageMetaContent;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/** Local SEO command protocol: JSON output, explicit locales and no reads that persist content. */
abstract class SeoCommand extends Command
{
    /** Execute a SEO protocol command, restoring the process locale even when validation fails. */
    final public function handle(): int
    {
        $previousLocale = app()->getLocale();
        try {
            $locale = $this->option('locale');
            if (! is_string($locale) || ! array_key_exists($locale, config('app.locales'))) {
                throw new InvalidArgumentException(trans('seo.invalid_locale'));
            }
            app()->setLocale($locale);
            $result = $this->result($locale);
            $this->output->writeln(json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), OutputInterface::OUTPUT_RAW);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            if (! $exception instanceof InvalidArgumentException) {
                report($exception);
            }
            $this->output->writeln(json_encode([
                'ok' => false,
                'message' => $exception instanceof InvalidArgumentException ? $exception->getMessage() : trans('seo.failed'),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), OutputInterface::OUTPUT_RAW);

            return self::FAILURE;
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    /** @return array<string, mixed> */
    abstract protected function result(string $locale): array;

    protected function section(string $key): SeoSuggestionSection
    {
        return SeoSuggestionSection::configuredSection($key)
            ?? throw new InvalidArgumentException(trans('seo.invalid_section'));
    }

    /** @return array{SeoSuggestionSection, Model} */
    protected function record(mixed $id): array
    {
        if (! is_string($id) || ! preg_match('/^([^:]+):([^:]+)$/D', $id, $parts)) {
            throw new InvalidArgumentException(trans('seo.invalid_id'));
        }
        $section = $this->section($parts[1]);
        $record = $section->context->model()->newQuery()->find($parts[2]);
        if ($record === null) {
            throw new InvalidArgumentException(trans('seo.invalid_id'));
        }

        return [$section, $record];
    }

    /** @return array<string, mixed> */
    protected function page(SeoSuggestionSection $section, Model $record, string $locale): array
    {
        if (! $record instanceof PageMetaContent) {
            throw new InvalidArgumentException(trans('seo.invalid_section'));
        }
        $parentId = $record->getAttribute('parent_id');

        return [
            'id' => $section->context->section.':'.$record->getKey(),
            'parentId' => $parentId ? $section->context->section.':'.$parentId : null,
            'group' => $section->contentType(),
            'title' => (string) (method_exists($record, 'translate') ? $record->translate($locale, false)?->getAttribute('title') : $record->getAttribute('title')),
            'url' => method_exists($record, 'getPermalinkWithoutSaving')
                ? $record->getPermalinkWithoutSaving($locale) : $record->getPermalink($locale),
            'seo' => SeoLanguageStatus::valuesForRecord($record, $locale),
        ];
    }
}
