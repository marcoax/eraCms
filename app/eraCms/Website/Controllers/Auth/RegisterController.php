<?php

namespace App\eraCms\Website\Controllers\Auth;

use App\eraCms\Domain\Store\Cart\Action\AddCartToRegisteredUserAction;
use App\eraCms\Domain\User\Contracts\EraCmsRegistersUser;
use App\eraCms\SeoTools\PageMeta;
use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RegisterController extends Controller
{
    use RegistersUsers;

    protected string $redirectTo = '/';

    public string $localePrefix;

    public function __construct()
    {
        $this->middleware('guest');
        $this->localePrefix = get_locale();
        $this->redirectTo = $this->localePrefix.'/';
    }

    public function showRegistrationForm()
    {
        $article = Article::findBySlug('register', app()->getLocale());
        PageMeta::apply($article);

        return view('website.auth.register', compact('article'));
    }

    /**
     * @return Response
     */
    public function register(Request $request, EraCmsRegistersUser $registerUser)
    {
        $user = $registerUser->handle($request->all());

        if ($request->redirectTo) {
            if (in_array($request->redirectTo, config('eraCms.security.redirectTo')) == true) {
                $this->redirectTo = $request->redirectTo;
            }
        }

        event(new Registered($user));

        $this->guard()->login($user);

        (new AddCartToRegisteredUserAction)->handle($user);

        return $this->registered($request, $user)
            ?: redirect($this->redirectPath());
    }
}
