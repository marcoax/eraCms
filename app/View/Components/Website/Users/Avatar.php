<?php

namespace App\View\Components\Website\Users;

use App\eraCms\Tools\Media\MediaUploadConstraints;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Avatar extends Component
{
    public User $user;

    public string $avatarAccept;

    public int $avatarMaxKilobytes;

    public int $avatarMaxDimension;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct()
    {
        // get the  current user
        $this->user = auth_user();

        $avatarUploadConstraints = MediaUploadConstraints::avatar();
        $this->avatarAccept = $avatarUploadConstraints->accept();
        $this->avatarMaxKilobytes = $avatarUploadConstraints->maxKilobytes();
        $this->avatarMaxDimension = $avatarUploadConstraints->maxDimension();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|string|\Closure|\Illuminate\View\View
    {
        return view('components.website.users.avatar');
    }
}
