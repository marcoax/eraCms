<?php

namespace App\View\Components\Website\Partials;

use App\Models\Article;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

class Footer extends Component
{
    public $privacyLinks;

    /**
     * The link columns managed from the admin, without the empty ones:
     * "site" lists the navbar pages (`ArticleBuilder::menuItems()`), "support"
     * the `footer_menu` ones. None when `navigation.footer_menus` is off.
     *
     * @var list<array{key: string, title: string, pages: Collection<int, Article>}>
     */
    public array $menuColumns;

    public function __construct()
    {
        $this->privacyLinks = $this->getPrivacyLink();
        $this->menuColumns = $this->menuColumns();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): string|View
    {
        return view('components.website.partials.footer');
    }

    /**
     * @return list<array{key: string, title: string, pages: Collection<int, Article>}>
     */
    private function menuColumns(): array
    {
        if (! config('eraCms.website.option.navigation.footer_menus', true)) {
            return [];
        }

        $columns = [
            ['key' => 'site', 'title' => trans('website.footer.site'), 'pages' => Article::menuItems()->get()],
            ['key' => 'support', 'title' => trans('website.footer.support'), 'pages' => Article::publishedTranslated()->footerMenu()->orderBy('sort')->get()],
        ];

        return array_values(array_filter($columns, fn (array $column): bool => $column['pages']->isNotEmpty()));
    }

    protected function getPrivacyLink()
    {
        return Article::find([3, 20]);
    }

    public function getPrivacyPermalink($id)
    {
        return $this->privacyLinks->where('id', $id)->first()?->getPermalink();
    }
}
