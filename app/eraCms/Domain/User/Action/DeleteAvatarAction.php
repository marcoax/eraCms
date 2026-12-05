<?php

namespace App\eraCms\Domain\User\Action;

use AllowDynamicProperties;
use App\eraCms\Admin\Dictionary\MediaDiskType;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

#[AllowDynamicProperties] class DeleteAvatarAction
{
    protected User $user;

    public function __construct(User $user)
    {
        $this->user = $user;
        $this->storage = Storage::disk(MediaDiskType::Users->value);
    }

    public function execute(): bool
    {
        $this->deleteAvatarFromDisk();

        return $this->user->update(['avatar' => null]);
    }

    public function deleteAvatarFromDisk()
    {
        if ($this->user->hasAvatar()) {
            $this->storage->delete($this->user->avatar);
        }

        return false;
    }
}
