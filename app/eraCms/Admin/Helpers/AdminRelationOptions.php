<?php

namespace App\eraCms\Admin\Helpers;

/**
 * The options a relation field offers, read with the same query the form renders
 * them with (`filter`, `whereRaw`), so a submit can be held to what the form showed.
 */
final class AdminRelationOptions
{
    use AdminFormRelation;

    /**
     * @param  array<string, mixed>  $property  the relation field's spec
     */
    public function __construct(private readonly array $property) {}

    /**
     * The values a submit may carry: each option's `foreign_key`, `id` by default.
     *
     * @return array<int, string>
     */
    public function keys(): array
    {
        $key = data_get($this->property, 'foreign_key', 'id');

        return $this->getRelation([])->pluck($key)->map(strval(...))->all();
    }
}
