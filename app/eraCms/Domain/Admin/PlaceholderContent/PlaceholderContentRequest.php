<?php

namespace App\eraCms\Domain\Admin\PlaceholderContent;

use Closure;

/**
 * What a provider receives: for each locale, the fields to fill, and an optional
 * check that refuses a short value already in use, so the list's titles stay distinct.
 * Section, content type, site name, the texts the operator already wrote and the site's
 * activity are the context an AI provider writes for; the local one ignores them.
 */
final readonly class PlaceholderContentRequest
{
    /**
     * @param  array<string, list<PlaceholderContentField>>  $fields  Locale to the fields to fill in it.
     * @param  (Closure(string, string, string): bool)|null  $isTaken  Field, locale and value; true when the value is in use.
     * @param  array<string, array<string, string>>  $written  Locale to field name to the plain text the operator already wrote in it.
     * @param  string  $activity  What the site's organisation does; empty when unknown.
     */
    public function __construct(
        public array $fields,
        public ?Closure $isTaken = null,
        public ?string $section = null,
        public string $contentType = '',
        public string $siteName = '',
        public array $written = [],
        public string $activity = '',
    ) {}

    public function isTaken(PlaceholderContentField $field, string $locale, string $value): bool
    {
        return $this->isTaken !== null && ($this->isTaken)($field->name, $locale, $value);
    }
}
