<?php

namespace App\eraCms\Domain\Admin\SeoSuggestion\Contracts;

use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionFailedException;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionRequest;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionResult;

/**
 * Draws three SEO Suggestions for one locale from its sources, or a reason why
 * the sources are not enough. `eraCms.admin.seo_suggestion.driver` picks the
 * implementation (see AppServiceProvider).
 */
interface SeoSuggestionProvider
{
    /**
     * Whether the provider can answer at all; when not, the feature stays hidden.
     */
    public function isAvailable(): bool;

    /**
     * @throws SeoSuggestionFailedException When the provider fails or its answer is unusable.
     */
    public function suggest(SeoSuggestionRequest $request): SeoSuggestionResult;
}
