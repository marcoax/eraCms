@php
    $article = isset($article) ? $article : null;
    $locale_article = isset($locale_article) ? $locale_article : $article;
    $navBarComponent = NavigationMenu::resolveView();
@endphp
<x-dynamic-component :component="$navBarComponent" :article="$article" :locale_article="$locale_article" />
