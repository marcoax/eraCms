<?php

namespace App\eraCms\Website\Controllers\Auth;

use App\eraCms\SeoTools\PageMeta;
use App\eraCms\Tools\ActiveAccount;
use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;

class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

    public function __construct()
    {
        $this->middleware('guest');
    }

    public function showLinkRequestForm()
    {
        $article = Article::findBySlug(config('eraCms.website.option.auth.default_page'), app()->getLocale());

        PageMeta::apply($article, title: trans('message.password_forgot'));

        return view('website.auth.password', compact('article'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function credentials(Request $request): array
    {
        return ActiveAccount::credentials($request->only('email'));
    }
}
