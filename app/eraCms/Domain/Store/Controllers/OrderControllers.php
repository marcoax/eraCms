<?php

namespace App\eraCms\Domain\Store\Controllers;

use App\eraCms\SeoTools\PageMeta;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class OrderControllers extends Controller
{
    public function index()
    {
        $article = $this->getPage('dashboard');

        return view('eracms_store::order.index', compact('article'));
    }

    public function show(Order $order)
    {
        abort_unless($order->isOwnedBy(Auth::user()), 404);

        $article = $this->getPage('dashboard');
        PageMeta::apply($article);

        return view('eracms_store::order.detail', compact('article', 'order'));
    }

    public function getPage($slug)
    {
        return Article::findBySlug($slug, app()->getLocale());
    }
}
