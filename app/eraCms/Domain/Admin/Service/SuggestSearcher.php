<?php

namespace App\eraCms\Domain\Admin\Service;

use App\eraCms\Domain\Admin\AdminSuggestField;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

final class SuggestSearcher
{
    /**
     * The suggest box shows a handful of entries; the query is capped rather than
     * loading every match of a one-letter term.
     */
    private const LIMIT = 25;

    /**
     * @return Collection<int, array{id: mixed, value: mixed}>
     */
    public function search(AdminSuggestField $field, string $term): Collection
    {
        $query = $field->model->newQuery()->select($this->columns($field));

        $this->applyTerm($query, $field, $term);

        if ($field->filters !== []) {
            $query->where($field->filters);
        }

        return $query->limit(self::LIMIT)->get()->map(fn (Model $record): array => $this->suggestion($field, $record));
    }

    /**
     * The record a submitted value names within the configured filter, so a restored selection shows its caption.
     *
     * @return array{id: mixed, value: mixed}|null
     */
    public function findByValue(AdminSuggestField $field, string $value): ?array
    {
        $record = $field->model->newQuery()
            ->select($this->columns($field))
            ->where($field->valueField, $value)
            ->where($field->filters)
            ->first();

        return $record === null ? null : $this->suggestion($field, $record);
    }

    /**
     * @return array{id: mixed, value: mixed}
     */
    private function suggestion(AdminSuggestField $field, Model $record): array
    {
        return [
            'id' => $record->{$field->valueField},
            'value' => $record->{$field->captionField},
        ];
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function applyTerm(Builder $query, AdminSuggestField $field, string $term): void
    {
        $pattern = '%'.$this->escapeLike($term).'%';

        if ($field->isTranslatableCaption()) {
            $query->whereTranslationLike($field->captionField, $pattern);

            return;
        }

        $query->where(function (Builder $builder) use ($field, $pattern): void {
            foreach ($field->searchFields as $column) {
                $builder->orWhere($column, 'like', $pattern);
            }
        });
    }

    /**
     * The columns the response reads. A translated caption is not one of them: it
     * comes from the translation relation, which needs the key instead.
     *
     * @return array<int, string>
     */
    private function columns(AdminSuggestField $field): array
    {
        $columns = [$field->model->getKeyName(), $field->valueField];

        if (! $field->isTranslatableCaption()) {
            $columns[] = $field->captionField;
        }

        return array_values(array_unique($columns));
    }

    /**
     * A term is matched literally: its own wildcards are data, not syntax.
     */
    private function escapeLike(string $term): string
    {
        return addcslashes($term, '%_\\');
    }
}
