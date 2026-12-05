<?php

namespace App\eraCms\Domain\Admin\PlaceholderContent\Contracts;

use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentFailedException;
use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentRequest;

/**
 * Generates Placeholder Content for a set of fields, locales and size. The form
 * button resolves this contract from `eraCms.admin.placeholder_content.driver`
 * (see AppServiceProvider); the list always uses LocalPlaceholderContentProvider.
 */
interface PlaceholderContentProvider
{
    public function isAvailable(): bool;

    /**
     * @return array<string, array<string, string>> Locale to field name to value, for every requested field.
     *
     * @throws PlaceholderContentFailedException When the provider fails or answers something unusable.
     */
    public function generate(PlaceholderContentRequest $request): array;
}
