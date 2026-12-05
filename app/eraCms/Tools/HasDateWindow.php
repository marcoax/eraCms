<?php

namespace App\eraCms\Tools;

use Carbon\Carbon;

/**
 * Optional date window on a model, with both bounds inclusive of the whole day.
 *
 * The `@property` lines say what `casts()` already does: Larastan reads model
 * property types from the column types, where a `date` column is a string.
 *
 * @property Carbon|null $date_start
 * @property Carbon|null $date_end
 */
trait HasDateWindow
{
    /**
     * @return array{date_start: 'date', date_end: 'date'}
     */
    protected function casts(): array
    {
        return [
            'date_start' => 'date',
            'date_end' => 'date',
        ];
    }

    protected function isWithinDateWindow(): bool
    {
        $now = Carbon::now();
        if ($this->date_start && $now->lt($this->date_start)) {
            return false;
        }
        if ($this->date_end && $now->gte($this->date_end->copy()->addDay())) {
            return false;
        }

        return true;
    }
}
