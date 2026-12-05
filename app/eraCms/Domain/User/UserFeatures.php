<?php

namespace App\eraCms\Domain\User;

class UserFeatures
{
    /**
     * @return bool
     */
    public static function enabled(string $feature)
    {
        return in_array($feature, config('eraCms.website.users.features', []));
    }

    /**
     * @return bool
     */
    public static function optionEnabled(string $feature, string $option)
    {
        return static::enabled($feature) &&
            config("eraCms.website.users.{$feature}.{$option}") === true;
    }

    /**
     * @return bool
     */
    public static function managesProfileAvatar()
    {
        return static::enabled(static::profileAvatar());
    }

    /**
     * @return string
     */
    public static function profileAvatar()
    {
        return 'profile-avatar';
    }

    /**
     * @return bool
     */
    public static function hasAccountDeletionFeatures()
    {
        return static::enabled(static::accountDeletion());
    }

    /**
     * @return string
     */
    public static function accountDeletion()
    {
        return 'account-deletion';
    }
}
