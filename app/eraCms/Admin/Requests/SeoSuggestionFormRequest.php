<?php

namespace App\eraCms\Admin\Requests;

use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The SEO Suggestion request: section, locale, the current unsaved source values and the options to avoid on Regenerate.
 * Access is checked by `AdminGeneratorRole` on the section. An option to avoid may be at most twice the
 * recommended length of its SEO field, the one `HasSeoFields` reads from `seotools.lara_setting`.
 */
class SeoSuggestionFormRequest extends FormRequest
{
    public function authorize(): true
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'section' => ['required', 'string'],
            'tone' => ['sometimes', 'string', Rule::in(array_keys(config('eraCms.admin.seo_suggestion.tones')))],
            'locale' => ['required', 'string', Rule::in(array_keys((array) config('app.locales')))],
            'sources' => ['present', 'array'],
            'sources.*' => ['nullable', 'string'],
            'avoid' => ['array', 'max:'.SeoSuggestionRequest::MAX_AVOIDED_OPTIONS],
            'avoid.*.title' => ['required', 'string', 'max:'.(2 * (int) config('seotools.lara_setting.title'))],
            'avoid.*.description' => ['required', 'string', 'max:'.(2 * (int) config('seotools.lara_setting.description'))],
        ];
    }
}
