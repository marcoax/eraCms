<?php

namespace App\eraCms\Domain\Admin\PlaceholderContent;

use App\eraCms\Domain\Admin\PlaceholderContent\Contracts\PlaceholderContentProvider;
use App\eraCms\Tools\Ai\AiGenerationFailedException;
use App\eraCms\Tools\Ai\AiGenerator;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * One AI request covers all requested locales. Accept the answer only when
 * every field is present, starts with the configured marker and fits its limit.
 */
class AiPlaceholderContentProvider implements PlaceholderContentProvider
{
    /**
     * A long text may run to this many times the words of its size before it is refused.
     */
    public const LONG_TEXT_TOLERANCE = 2;

    public function __construct(private readonly AiGenerator $ai) {}

    public function isAvailable(): bool
    {
        return $this->ai->hasCredentials(PlaceholderContentAgent::configuredProvider());
    }

    public function generate(PlaceholderContentRequest $request): array
    {
        $names = array_map(
            fn (array $fields): array => array_map(fn (PlaceholderContentField $field): string => $field->name, $fields),
            $request->fields,
        );

        try {
            $answer = $this->ai->generateStructured(new PlaceholderContentAgent($request->section, $names), view('admin.placeholder_content.prompt', [
                'request' => $request,
                'marker' => $this->marker(),
                'languages' => (array) config('app.locales'),
            ])->render());
        } catch (AiGenerationFailedException $failure) {
            throw new PlaceholderContentFailedException($failure->getMessage(), $failure->context());
        }

        $values = [];

        foreach ($request->fields as $locale => $fields) {
            foreach ($fields as $field) {
                $values[$locale][$field->name] = $this->value($answer[$locale][$field->name] ?? null, $field, $locale);
            }
        }

        return $values;
    }

    /**
     * The answered text of one field, markup removed.
     *
     * @throws PlaceholderContentFailedException When the text is missing, lacks the marker or is past the field's limit.
     */
    private function value(mixed $text, PlaceholderContentField $field, string $locale): string
    {
        $markup = '';

        if (is_string($text) && $text !== '') {
            $document = HTMLDocument::createFromString('<body>'.$text.'</body>', LIBXML_NOERROR, 'UTF-8');
            $markup = $this->paragraphMarkup($document->body);
        }

        $plain = trim(html_entity_decode(str_replace(['<p>', '</p>'], ' ', $markup), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = $field->isHtml ? trim($markup) : $plain;
        $name = $locale.'.'.$field->name;

        if ($plain === '') {
            throw new PlaceholderContentFailedException('The answer has no text for ['.$name.'].');
        }

        if (mb_stripos($plain, $this->marker()) !== 0) {
            throw new PlaceholderContentFailedException('The text of ['.$name.'] does not start with the marker.');
        }

        $isOverLimit = $field->isLong
            ? count(preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: []) > self::LONG_TEXT_TOLERANCE * $field->size->words()
            : mb_strlen($plain) > $field->maxLength;

        if ($isOverLimit) {
            throw new PlaceholderContentFailedException('The text of ['.$name.'] is past its limit.');
        }

        return $text;
    }

    /**
     * Rebuild only attribute-free paragraphs and escaped text; other blocks separate words.
     */
    private function paragraphMarkup(Node $node): string
    {
        if ($node instanceof Text) {
            return htmlspecialchars($node->data, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $contents = '';

        foreach ($node->childNodes as $child) {
            $contents .= $this->paragraphMarkup($child);
        }

        if ($node instanceof Element) {
            $tag = strtolower($node->localName);

            if ($tag === 'p') {
                return '<p>'.$contents.'</p>';
            }

            if (in_array($tag, ['address', 'article', 'aside', 'blockquote', 'br', 'dd', 'div', 'dl', 'dt', 'figcaption', 'figure', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'li', 'main', 'nav', 'ol', 'pre', 'section', 'table', 'td', 'th', 'tr', 'ul'], true)) {
                return ' '.$contents.' ';
            }
        }

        return $contents;
    }

    private function marker(): string
    {
        return trim((string) config('eraCms.admin.placeholder_content.marker'));
    }
}
