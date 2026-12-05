<?php

namespace App\eraCms\Website\Controllers\Auth;

use App\eraCms\SeoTools\PageMeta;
use App\eraCms\Tools\ActiveAccount;
use App\eraCms\Tools\PasswordRules;
use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    use ResetsPasswords;

    protected string $redirectTo = '/users/dashboard';

    protected string $redirectPath = '/users/dashboard';

    public string $localePrefix;

    /**
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
        $this->localePrefix = get_locale();
        $this->redirectTo = $this->localePrefix.'/users/dashboard';
        $this->redirectPath = $this->localePrefix.'/users/dashboard';
    }

    public function showResetForm(Request $request, $token = null)
    {
        $article = Article::findBySlug(config('eraCms.website.option.auth.default_page'), app()->getLocale());

        PageMeta::apply($article, title: trans('message.password_reset'));

        return view('website.auth.reset')->with(
            ['token' => $token, 'email' => $request->email, 'article' => $article]
        );
    }

    /**
     * @param  string  $response
     * @return RedirectResponse|JsonResponse
     */
    protected function sendResetFailedResponse(Request $request, $response)
    {
        if ($response == 'passwords.user') {
            $response = 'passwords.invalid';
        }

        return redirect()->back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => trans($response)]);
    }

    protected function resetPassword($user, $password)
    {
        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        $this->guard()->login($user);
    }

    protected function rules()
    {
        return [
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'string', PasswordRules::policy()],
            'password_confirmation' => 'required|same:password',
        ];
    }

    protected function validationErrorMessages(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function credentials(Request $request): array
    {
        return ActiveAccount::credentials($request->only('email', 'password', 'password_confirmation', 'token'));
    }
}
