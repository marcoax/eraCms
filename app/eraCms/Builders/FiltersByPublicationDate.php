<?php

namespace App\eraCms\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * The "published from" query filter for content with a publication date.
 *
 * A record with no publication date, or one already reached, is published;
 * one dated in the future is not. Distinct from the Display Window, which is
 * evaluated at render time and concerns widgets only.
 *
 * Mix it into an `EraCmsBuilder` subclass and call it from `published()`;
 * order listings with `latestByPublicationDate()`.
 */
trait FiltersByPublicationDate
{
    /**
     * Published-from filter on a date or datetime column, qualified with the model table; null means published.
     */
    public function publicationDateReached(string $column = 'published_at'): static
    {
        $column = $this->qualifyColumn($column);

        return $this->where(fn (Builder $query): Builder => $query
            ->whereNull($column)
            ->orWhere($column, '<=', Carbon::now()));
    }

    /**
     * Newest first by publication date; an undated record sorts by its creation date, ties by id.
     */
    public function latestByPublicationDate(string $column = 'published_at'): static
    {
        $grammar = $this->getQuery()->getGrammar();

        return $this
            ->orderByRaw('COALESCE('.$grammar->wrap($this->qualifyColumn($column)).', '.$grammar->wrap($this->qualifyColumn('created_at')).') desc')
            ->orderByDesc($this->qualifyColumn('id'));
    }
}
