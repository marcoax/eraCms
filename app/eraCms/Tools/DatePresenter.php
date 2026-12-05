<?php

namespace App\eraCms\Tools;

use Illuminate\Database\Eloquent\Model;

/**
 * Use a plain `date` cast: `date:Y-m-d` drops the stored midnight suffix and
 * breaks SQLite comparisons against Carbon query bindings.
 * Resource dates must be formatted explicitly to avoid UTC timezone shifts.
 *
 * @mixin Model
 */
trait DatePresenter
{
    /**
     * The calendar date in `$attribute` as ISO 8601 `YYYY-MM-DD` (R09), or null
     * when the column is empty.
     *
     * The cast's own `Y-m-d` format only reaches `toArray()`. A resource builds
     * its payload by hand, so the `Carbon` instance would be serialized with a
     * time and shifted to UTC — `2026-08-16` leaves as `2026-08-15T22:00:00Z`.
     * This is where that is decided instead.
     */
    public function isoDate(string $attribute): ?string
    {
        return $this->{$attribute}?->toDateString();
    }
}
