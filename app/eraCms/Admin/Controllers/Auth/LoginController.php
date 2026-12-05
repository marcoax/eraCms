<?php

namespace App\eraCms\Admin\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use LogicException;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    /**
     * @var string
     */
    protected $redirectTo = '';

    protected string $loginPath = '';

    protected string $redirectPath = '';

    protected mixed $redirectAfterLogout = '';

    protected string $localePrefix = '';

    public function __construct()
    {
        $this->redirectTo = admin_resolve_route('/login');
        $this->redirectPath = admin_resolve_route('/login');
        $this->loginPath = admin_resolve_route('/login');
        $this->redirectAfterLogout = admin_resolve_path();
    }

    public function showLoginForm()
    {
        return view('admin.auth.login');
    }

    protected function credentials(Request $request)
    {
        return array_merge($request->only($this->username(), 'password'), ['is_active' => 1]);
    }

    protected function guard()
    {
        return Auth::guard('admin');
    }

    public function logout(Request $request): RedirectResponse
    {
        $webGuard = Auth::guard('web');

        if (! $webGuard instanceof SessionGuard) {
            throw new LogicException('The web guard must use the session driver for admin logout.');
        }

        Auth::guard('admin')->logout();
        $webGuard->logoutCurrentDevice();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(property_exists($this, 'redirectAfterLogout') ? $this->redirectAfterLogout : admin_resolve_path());
    }
}
