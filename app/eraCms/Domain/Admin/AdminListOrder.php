<?php

namespace App\eraCms\Domain\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Resolve request aliases against configured columns, never raw SQL from the client.
 * The list query and its headers share this parser so their ordering stays consistent.
 */
final readonly class AdminListOrder
{
    public const int MAX_SORTS = 3;

    private const array DIRECTIONS = ['asc', 'desc'];

    /**
     * @param  list<array{column: string, direction: 'asc'|'desc'}>  $sorts  The database columns, in order of precedence.
     * @param  array<string, 'asc'|'desc'>  $requested  The aliases the request sorts on, in order of precedence; empty under the configured default.
     */
    private function __construct(
        public array $sorts,
        private array $requested,
    ) {}

    /**
     * @throws ValidationException When the request names an alias the section does
     *                             not declare orderable, or an unknown direction.
     */
    public static function resolve(AdminSectionConfig $config, Request $request): self
    {
        $orderable = $config->orderableAliases();
        $aliases = self::validated($request, 'orderBy', array_keys($orderable));
        $directions = self::validated($request, 'orderType', self::DIRECTIONS, strtolower(...));
        $default = $config->defaultOrderDirection();

        $requested = [];
        foreach ($aliases as $index => $alias) {
            if (count($requested) === self::MAX_SORTS) {
                break;
            }

            if (in_array($orderable[$alias], self::columnsOf($requested, $orderable), true)) {
                continue;
            }

            $requested[$alias] = self::direction($directions[$index] ?? $default);
        }

        if ($requested === []) {
            $direction = self::direction(reset($directions) ?: $default);

            return new self(
                sorts: array_map(fn (string $column): array => ['column' => $column, 'direction' => $direction], $config->defaultOrderColumns()),
                requested: [],
            );
        }

        $sorts = [];
        foreach ($requested as $alias => $direction) {
            $sorts[] = ['column' => $orderable[$alias], 'direction' => $direction];
        }

        return new self(sorts: $sorts, requested: $requested);
    }

    public function isRequested(): bool
    {
        return $this->requested !== [];
    }

    /**
     * @return 'asc'|'desc'|null
     */
    public function directionOf(string $alias): ?string
    {
        return $this->requested[$alias] ?? null;
    }

    public function rankOf(string $alias): ?int
    {
        $position = array_search($alias, array_keys($this->requested), true);

        return $position === false ? null : $position + 1;
    }

    /**
     * The values of one ordering parameter, keyed by their position so an alias
     * pairs with the direction at the same index. Anything outside the allowed
     * set is rejected before it reaches the query; the error stays on the
     * parameter's own name whichever shape the request used.
     *
     * @param  list<string>  $allowed
     * @param  ?callable(string): string  $normalize
     * @return array<int|string, string>
     */
    private static function validated(Request $request, string $key, array $allowed, ?callable $normalize = null): array
    {
        $values = [];

        foreach (self::requested($request, $key) as $index => $value) {
            $value = $normalize !== null && is_string($value) ? $normalize($value) : $value;

            Validator::make([$key => $value], [$key => ['string', Rule::in($allowed)]])->validate();

            $values[$index] = $value;
        }

        /** @var array<int|string, string> */
        return $values;
    }

    /**
     * An absent or empty value leaves the ordering to the configuration; anything
     * present is handed to the validator as it came, so a non-string fails there
     * rather than falling back silently. A scalar is the one-entry form.
     *
     * @return array<int|string, mixed>
     */
    private static function requested(Request $request, string $key): array
    {
        $value = $request->input($key);
        $values = is_array($value) ? $value : [$value];

        return array_filter($values, fn (mixed $entry): bool => $entry !== null && $entry !== '');
    }

    /**
     * @param  array<string, 'asc'|'desc'>  $requested
     * @param  array<string, string>  $orderable
     * @return list<string>
     */
    private static function columnsOf(array $requested, array $orderable): array
    {
        return array_map(fn (string $alias): string => $orderable[$alias], array_keys($requested));
    }

    /**
     * @return 'asc'|'desc'
     */
    private static function direction(string $value): string
    {
        return strtolower($value) === 'desc' ? 'desc' : 'asc';
    }
}
