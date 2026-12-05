<?php

namespace App\eraCms\Domain\User;

use App\eraCms\Admin\Dictionary\MediaDiskType;
use Illuminate\Support\Facades\Storage;

trait UserPresenter
{
    public function getNameAttribute()
    {
        return $this->firstname.' '.$this->lastname;
    }

    public function getAvatarUrl()
    {
        $path = config('eraCms.admin.path.users_repository').'/'.$this->avatar;

        return era_media_url($path);
    }

    public function hasAvatar()
    {
        if ($this->avatar) {
            return Storage::disk(MediaDiskType::Users->value)->exists($this->avatar);
        }
    }
}
