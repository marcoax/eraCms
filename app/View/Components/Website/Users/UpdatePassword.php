<?php

namespace App\View\Components\Website\Users;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class UpdatePassword extends Component
{
    public User $user;

    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct()
    {
        // get the  current user
        $this->user = auth_user();
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        return view('components.website.users.update-password');
    }
}
