<?php

namespace App\eraCms\Admin\Dictionary;

use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

enum SearchFieldType: string
{
    case DATE = 'date';
    case DATE_RANGE = 'date_range';
    case INTEGER = 'integer';
    case NULL_CHECK = 'null_check';
    case NUMBER = 'number';
    case RELATION = 'relation';
    case SELECT = 'select';
    case SUGGEST = 'suggest';
    case TEXT = 'text';

    /**
     * @param  array<string, mixed>  $field
     */
    public static function fromField(array $field): self
    {
        $type = (string) data_get($field, 'type', '');

        return self::tryFrom($type) ?? throw new UnknownSearchFieldTypeException($type);
    }

    public function component(): string
    {
        return match ($this) {
            self::NULL_CHECK, self::RELATION, self::SELECT => 'ui.selectable',
            self::SUGGEST => 'ui.suggestable',
            self::DATE, self::DATE_RANGE, self::INTEGER, self::NUMBER, self::TEXT => 'ui.input',
        };
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array{from_date: mixed, to_date: mixed}|null  $dateRangeBounds
     */
    public function applyTo(Builder $query, string $key, array $field, mixed $value, ?array $dateRangeBounds = null): void
    {
        match ($this) {
            self::RELATION => $query->whereRelation($field['relation'], $this->queriedColumn($key, $field), $value),
            self::DATE => $query->whereDate($key, '=', self::formatDate($value)),
            self::DATE_RANGE => self::applyDateRange($query, $key, $this->queriedColumn($key, $field), $value, $dateRangeBounds),
            self::INTEGER => $query->where($key, $value),
            self::NULL_CHECK => self::applyNullCheck($query, $key, $value),
            self::NUMBER, self::SELECT, self::SUGGEST, self::TEXT => self::applyEqualsOrLike($query, $key, $field, $value),
        };
    }

    /**
     * The column the constraint reads: on the model itself, or on the related model
     * named by `relation` for a relation search. What `applyTo()` queries, exposed so
     * a caller can check the column before the query is built.
     *
     * @param  array<string, mixed>  $field
     */
    public function queriedColumn(string $key, array $field): string
    {
        return match ($this) {
            self::RELATION => (string) data_get($field, 'key', 'id'),
            self::DATE_RANGE => (string) $field['field'],
            default => $key,
        };
    }

    public function acceptsValue(string $value): bool
    {
        if ($this !== self::DATE && $this !== self::DATE_RANGE) {
            return true;
        }

        try {
            self::formatDate($value);
        } catch (InvalidFormatException) {
            return false;
        }

        return true;
    }

    /**
     * @param  array{from_date: mixed, to_date: mixed}|null  $dateRangeBounds
     *
     * @see docs/adr/0009-admin-date-range-single-bound.md
     */
    private static function applyDateRange(Builder $query, string $key, string $column, mixed $value, ?array $dateRangeBounds): void
    {
        if ($dateRangeBounds !== null) {
            $dateFrom = self::formatDate($dateRangeBounds['from_date']);
            $dateToExclusive = Carbon::parse(self::formatDate($dateRangeBounds['to_date']))->addDay()->toDateString();
            if ($key === 'from_date') {
                $query->where($column, '>=', $dateFrom)->where($column, '<', $dateToExclusive);
            }

            return;
        }

        $query->whereDate($column, '=', self::formatDate($value));
    }

    /**
     * The options of a null check filter, value => label key; applyNullCheck() gives each its meaning.
     * A field's configured `options` relabel `filled` and `empty`, never add or rename a value.
     *
     * @param  array<string, string>  $labels
     * @return array<string, string>
     */
    public static function nullCheckOptions(array $labels = []): array
    {
        $defaults = ['filled' => 'filled', 'empty' => 'empty'];

        return array_replace($defaults, array_intersect_key($labels, $defaults));
    }

    /**
     * @param  Builder<Model>  $query
     */
    private static function applyNullCheck(Builder $query, string $key, mixed $value): void
    {
        match ($value) {
            'filled' => $query->whereNotNull($key),
            'empty' => $query->whereNull($key),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private static function applyEqualsOrLike(Builder $query, string $key, array $field, mixed $value): void
    {
        if (data_get($field, 'value') === 'id' || data_get($field, 'mode') == 'strict') {
            $query->where($key, $value);

            return;
        }

        $query->where($key, 'like', '%'.$value.'%');
    }

    private static function formatDate(mixed $value): string
    {
        return Carbon::parse(str_replace('/', '-', $value))->format('Y-m-d');
    }
}
