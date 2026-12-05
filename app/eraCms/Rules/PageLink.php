<?php

namespace App\eraCms\Rules;

use App\Models\Article;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * What the site button resolves (`Ui\Button::getLink()`): a full http(s) URL, used as
 * is, or the id of a page, turned into its permalink. A site path such as `/it/...`
 * would reach `page_permalink_by_id()` and render a broken link.
 */
class PageLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::accepts($value)) {
            $fail('validation.page_link')->translate();
        }
    }

    public static function accepts(mixed $value): bool
    {
        if (! is_scalar($value)) {
            return false;
        }

        $value = (string) $value;
        if (ctype_digit($value)) {
            return Article::query()->whereKey((int) $value)->exists();
        }

        return filter_var($value, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
}
