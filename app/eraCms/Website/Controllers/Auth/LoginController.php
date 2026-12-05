<?php

namespace App\eraCms\Website\Controllers\Auth;

use App\eraCms\Domain\Store\Facades\StoreFeatures;
use App\eraCms\Domain\Store\Facades\StoreHelper;
use App\eraCms\SeoTools\PageMeta;
use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Contracts\View\Factory;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected string $redirectTo = '/users/dashboard';

    protected string $loginPath = '/users/login';

    protected string $redirectPath = '/users/dashboard';

    protected string $redirectAfterLogout = '/users/login';

    protected string $localePrefix = '';

    protected string $registerView = 'website.auth.register';

    public function __construct()
    {
        $this->localePrefix = get_locale();
        $this->redirectTo = $this->localePrefix.'/users/dashboard';
        $this->redirectPath = $this->localePrefix.'/users/dashboard';
        $this->loginPath = $this->localePrefix.'/users/login';
        $this->redirectAfterLogout = $this->localePrefix.'/users/login';
    }

    /**
     * @return Factory|View
     */
    public function showLoginForm()
    {
        $article = Article::findBySlug('login', app()->getLocale());
        PageMeta::apply($article);

        return view('website.auth.login', compact('article'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->guard()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($this->redirectAfterLogout);
    }

    /**
     * @return RedirectResponse|Response|\Symfony\Component\HttpFoundation\Response
     *
     * @throws ValidationException
     */
    public function login(Request $request)
    {
        $this->validateLogin($request);

        if ($request->redirectTo) {
            if (in_array($request->redirectTo, config('eraCms.security.redirectTo')) == true) {
                $this->redirectTo = $request->redirectTo;
            }
        } elseif (! StoreFeatures::isStoreEnabled()) {
            $this->redirectTo = 'users/profile';
        }

        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);

            return $this->sendLockoutResponse($request);
        }

        if ($this->attemptLogin($request)) {
            if ($this->guard()->user()->isActive()) {
                return $this->sendLoginResponse($request);
            } else {
                $this->logout($request);
                $this->incrementLoginAttempts($request);

                return $this->sendInactiveUserLoginResponse($request);
            }
        }

        $this->incrementLoginAttempts($request);

        return $this->sendFailedLoginResponse($request);
    }

    protected function sendInactiveUserLoginResponse(Request $request)
    {
        $errors = [$this->username() => trans('auth.unauthorized')];

        if ($request->expectsJson()) {
            return response()->json($errors, 422);
        }

        return redirect()->back()
            ->withInput($request->only($this->username(), 'remember'))
            ->withErrors($errors);
    }

    /**
     * @return Response
     */
    protected function sendLoginResponse(Request $request)
    {
        if (StoreFeatures::isStoreEnabled()) {
            $cart = StoreHelper::getSessionCart();
        }

        $request->session()->regenerate();

        if (StoreFeatures::isStoreEnabled()) {
            if ($cart) {
                $user = Auth::user();
                $cart->user()->associate($user);
                $cart->save();
                StoreHelper::setSessionCart($cart);
            } else {
                $cart = StoreHelper::getUserCart();
                if ($cart) {
                    StoreHelper::setSessionCart($cart);
                }
            }
        }

        $this->clearLoginAttempts($request);

        return $this->authenticated($request, $this->guard()->user())
            ?: redirect()->intended($this->redirectPath());
    }
}
