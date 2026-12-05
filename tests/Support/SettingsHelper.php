<?php

namespace Tests\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

trait SettingsHelper
{
    protected function createSetting(string $key, string $value): void
    {
        Setting::factory()->create([
            'key' => $key,
            'value' => $value,
        ]);

        $this->flushSettingsCache();
    }

    /**
     * Writes the Setting that switches the SEO Suggestion on; null removes the row, as on an install that never seeded it.
     */
    protected function setSeoSuggestionSetting(?string $value): void
    {
        $key = (string) config('eraCms.admin.seo_suggestion.setting');

        Setting::query()->where('key', $key)->delete();

        if ($value === null) {
            $this->flushSettingsCache();

            return;
        }

        $this->createSetting($key, $value);
    }

    protected function flushSettingsCache(): void
    {
        Cache::store('file')->flush();
    }
}
