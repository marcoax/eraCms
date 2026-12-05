<?php

namespace App\eraCms\Tools;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The previous and next item around the current one, for any model, taken from a sequence the
 * caller has already loaded and ordered: no state on the model, no query to read them back.
 *
 * Navigation is circular: the first item's previous is the last, the last one's next is the
 * first. With fewer than two items, or with the current one missing from the sequence (the
 * admin preview of an unpublished record), there is nothing to link.
 */
final class PreviousNextItem
{
    /**
     * @template TModel of Model
     *
     * @param  TModel  $current
     * @param  Collection<int, TModel>  $sequence
     * @return array{previous: TModel, next: TModel}|null
     */
    public static function around(Model $current, Collection $sequence): ?array
    {
        $sequence = $sequence->values();
        $position = $sequence->search(fn (Model $item): bool => $item->is($current));

        if ($position === false || $sequence->count() < 2) {
            return null;
        }

        $lastPosition = $sequence->count() - 1;

        return [
            'previous' => $sequence[$position === 0 ? $lastPosition : $position - 1],
            'next' => $sequence[$position === $lastPosition ? 0 : $position + 1],
        ];
    }
}
