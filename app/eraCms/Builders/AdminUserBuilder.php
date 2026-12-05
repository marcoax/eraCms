<?php

namespace App\eraCms\Builders;

use App\Models\AdminUser;

/**
 * @template TModel of AdminUser
 *
 * @extends EraCmsBuilder<TModel>
 */
class AdminUserBuilder extends EraCmsBuilder
{
    /**
     * Leave the super users out of the query, so that the list and the export of
     * the administrators section build the same rows.
     */
    public function withoutSuperUsers(): static
    {
        return $this->whereDoesntHave('roles', function ($query) {
            $query->where('name', 'su');
        });
    }
}
