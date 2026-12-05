<?php

namespace App\eraCms\Domain\User\Action;

use App\Models\User;

class SetAvatarAction
{
    protected User $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function execute($avatar)
    {
        return $this->user->update(['avatar' => $avatar]);
    }
}
