<?php

namespace App\eraCms\Tools;

use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Psr\SimpleCache\InvalidArgumentException;

class SettingHelper
{
    /**
     * The colon keeps the collection key separate from individual setting keys.
     *
     * @return Collection<string, string|null>
     */
    public static function all(): Collection
    {
        return Cache::store('file')->remember(Setting::cachedKey('all', ':'), config('cache.ttl', 3600), function () {
            return Setting::query()->pluck('value', 'key');
        });
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function getOption(string $key): mixed
    {

        $cachedKey = Setting::cachedKey($key);
        if ((new Setting)->hasCacheByKey($cachedKey)) {
            $settingObj = (new Setting)->getCacheByKey($cachedKey);
        } else {
            $settingObj = Setting::firstWhere('Key', $key);
            (new Setting)->setCacheByKey($cachedKey, $settingObj);
        }

        return ($settingObj)
            ? $settingObj->value
            : '';
    }
}
