<?php

namespace App\eraCms\Permission;

use Illuminate\Cache\TaggedCache;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use InvalidArgumentException;

trait EraEntrustUserTrait
{
    /**
     * The role cache needs tags, which the database and file stores lack: it lives in the request-scoped array store whatever the default store is.
     */
    private function roleCache(): TaggedCache
    {
        return Cache::store('array')->tags($this->role_user_table);
    }

    public function cachedRoles()
    {
        $userPrimaryKey = $this->primaryKey;
        $cacheKey = 'entrust_roles_for_'.$this->getTable().'_'.$this->$userPrimaryKey;

        return $this->roleCache()->remember($cacheKey, Config::get('cache.entrust_ttl', 10), function () {
            return $this->roles()->get();
        });
    }

    public function save(array $options = [])
    {
        $result = parent::save($options);
        $this->roleCache()->flush();

        return $result;
    }

    public function delete(array $options = [])
    {
        $result = parent::delete();
        $this->roleCache()->flush();

        return $result;
    }

    public function restore()
    {
        $result = parent::restore();
        $this->roleCache()->flush();

        return $result;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Config::get('entrust.role'), $this->role_user_table, $this->user_foreign_key, Config::get('entrust.role_foreign_key'));
    }

    /**
     * Skip role cleanup on soft deletes so restoring the user also restores access.
     *
     * @return void
     */
    public static function boot()
    {
        parent::boot();

        static::deleting(function ($user) {
            if (! method_exists($user, 'bootSoftDeletes')) {
                $user->roles()->sync([]);
            }

            return true;
        });
    }

    /**
     * @param  array|string  $name  Role name or array of role names.
     * @param  bool  $requireAll  All roles in the array are required.
     */
    public function hasRole(array|string $name, bool $requireAll = false): bool
    {
        if (is_array($name)) {
            foreach ($name as $roleName) {
                $hasRole = $this->hasRole($roleName);

                if ($hasRole && ! $requireAll) {
                    return true;
                } elseif (! $hasRole && $requireAll) {
                    return false;
                }
            }

            return $requireAll;
        } else {
            foreach ($this->cachedRoles() as $role) {
                if ($role->name == $name) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  string|array  $permission  Permission string or array of permissions.
     * @param  bool  $requireAll  All permissions in the array are required.
     * @return bool
     */
    public function can($permission, $requireAll = false)
    {
        if (is_array($permission)) {
            foreach ($permission as $permName) {
                $hasPerm = $this->can($permName);

                if ($hasPerm && ! $requireAll) {
                    return true;
                } elseif (! $hasPerm && $requireAll) {
                    return false;
                }
            }

            return $requireAll;
        } else {
            foreach ($this->cachedRoles() as $role) {
                foreach ($role->cachedPermissions() as $perm) {
                    if (Str::is($permission, $perm->name)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * @param  string|array  $roles  Array of roles or comma separated string
     * @param  string|array  $permissions  Array of permissions or comma separated string.
     * @param  array  $options  validate_all (true|false) or return_type (boolean|array|both)
     * @return array|bool
     *
     * @throws InvalidArgumentException
     */
    public function ability($roles, $permissions, $options = [])
    {
        if (! is_array($roles)) {
            $roles = explode(',', $roles);
        }
        if (! is_array($permissions)) {
            $permissions = explode(',', $permissions);
        }

        if (! isset($options['validate_all'])) {
            $options['validate_all'] = false;
        } else {
            if ($options['validate_all'] !== true && $options['validate_all'] !== false) {
                throw new InvalidArgumentException;
            }
        }
        if (! isset($options['return_type'])) {
            $options['return_type'] = 'boolean';
        } else {
            if ($options['return_type'] != 'boolean' &&
                $options['return_type'] != 'array' &&
                $options['return_type'] != 'both') {
                throw new InvalidArgumentException;
            }
        }

        $checkedRoles = [];
        $checkedPermissions = [];
        foreach ($roles as $role) {
            $checkedRoles[$role] = $this->hasRole($role);
        }
        foreach ($permissions as $permission) {
            $checkedPermissions[$permission] = $this->can($permission);
        }

        // If validate all and there is a false in either
        // Check that if validate all, then there should not be any false.
        // Check that if not validate all, there must be at least one true.
        if (($options['validate_all'] && ! (in_array(false, $checkedRoles) || in_array(false, $checkedPermissions))) ||
            (! $options['validate_all'] && (in_array(true, $checkedRoles) || in_array(true, $checkedPermissions)))) {
            $validateAll = true;
        } else {
            $validateAll = false;
        }

        if ($options['return_type'] == 'boolean') {
            return $validateAll;
        } elseif ($options['return_type'] == 'array') {
            return ['roles' => $checkedRoles, 'permissions' => $checkedPermissions];
        } else {
            return [$validateAll, ['roles' => $checkedRoles, 'permissions' => $checkedPermissions]];
        }
    }

    /**
     * @param  mixed  $role
     */
    public function attachRole($role)
    {
        if (is_object($role)) {
            $role = $role->getKey();
        }

        if (is_array($role)) {
            $role = $role['id'];
        }

        $this->roles()->attach($role);
    }

    /**
     * @param  mixed  $role
     */
    public function detachRole($role)
    {
        if (is_object($role)) {
            $role = $role->getKey();
        }

        if (is_array($role)) {
            $role = $role['id'];
        }

        $this->roles()->detach($role);
    }

    /**
     * @param  mixed  $roles
     */
    public function attachRoles($roles)
    {
        foreach ($roles as $role) {
            $this->attachRole($role);
        }
    }

    /**
     * @param  mixed  $roles
     */
    public function detachRoles($roles = null)
    {
        if (! $roles) {
            $roles = $this->roles()->get();
        }

        foreach ($roles as $role) {
            $this->detachRole($role);
        }
    }
}
