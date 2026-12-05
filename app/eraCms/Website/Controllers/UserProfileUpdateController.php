<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Website\Requests\UpdateUserProfileRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class UserProfileUpdateController extends Controller
{
    public function __invoke(UpdateUserProfileRequest $request): RedirectResponse
    {
        auth_user()->update($request->validated());

        return redirect(url_locale(route('user.profile')))->with('success', trans('users.profile.update_profile_success'));
    }
}
