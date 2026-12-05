<?php

namespace App\eraCms\Admin\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\Factory;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\ThrottlesLogins;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Lang;
use Illuminate\View\View;

class AuthController extends Controller
{
    use ThrottlesLogins;

    protected string $redirectTo = '/admin/';

    protected string $loginPath = '/admin/login';

    protected string $redirectAfterLogout = '/admin/login';

    /**
     * @return Factory|View
     */
    public function getLogin()
    {
        return view('admin.login');
    }

    /**
     * @return $this|Factory|RedirectResponse|View
     */
    public function adminLogin()
    {
        $input = request()->all();

        if (count($input) > 0) {
            $auth = auth()->guard('admin');
            $credentials = [
                'email' => $input['email'],
                'password' => $input['password'],
            ];

            if ($auth->attempt($credentials)) {
                if ($auth->user()->is_active == 1) {
                    return redirect()->action('\App\eraCms\Admin\Controllers\AdminPagesController@home');
                } else {
                    Auth::guard('admin')->logout();

                    return redirect()->back()->withErrors([
                        'unauthorized' => Lang::has('auth.unauthorized') ? Lang::get('auth.unauthorized') : 'You are not authorized to proceed.',
                    ]);
                }
            } else {
                return redirect()->back()
                    ->withInput(request()->only('username', 'password'))
                    ->withErrors([
                        $this->loginUsername() => $this->getFailedLoginMessage(),
                    ]);
            }
        } else {
            return view('admin.login');
        }
    }

    public function getLogout(): Application|Redirector|\Illuminate\Contracts\Foundation\Application|RedirectResponse
    {
        return $this->logout();
    }

    public function logout(): Application|Redirector|\Illuminate\Contracts\Foundation\Application|RedirectResponse
    {
        Auth::guard('admin')->logout();

        return redirect(property_exists($this, 'redirectAfterLogout') ? $this->redirectAfterLogout : '/admin');
    }
}
