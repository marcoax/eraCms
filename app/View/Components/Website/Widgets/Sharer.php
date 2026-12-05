<?php

namespace App\View\Components\Website\Widgets;

use App\Models\Article;
use App\Models\News;
use Illuminate\View\Component;
use Illuminate\View\View;

class Sharer extends Component
{
    public string $permalink;

    /**
     * The channels listed in `eraCms.website.option.share`, in that order.
     * `copy_link` has no URL: the widget copies the permalink instead.
     *
     * @var list<array{key: string, label: string, icon: string, url: string|null}>
     */
    public array $channels;

    public function __construct(public Article|News $item)
    {
        $this->permalink = $item->getPermalink();
        $this->channels = $this->channels();
    }

    public function render(): View
    {
        return view('components.website.widgets.sharer');
    }

    /**
     * @return list<array{key: string, label: string, icon: string, url: string|null}>
     */
    private function channels(): array
    {
        $available = [
            'linkedin' => ['label' => 'LinkedIn', 'icon' => 'fa-brands fa-linkedin-in'],
            'facebook' => ['label' => 'Facebook', 'icon' => 'fa-brands fa-facebook-f'],
            'email' => ['label' => 'Email', 'icon' => 'fa-solid fa-envelope'],
            'copy_link' => ['label' => trans('website.share.copy_link'), 'icon' => 'fa-solid fa-link'],
        ];

        $channels = [];
        foreach ((array) config('eraCms.website.option.share') as $key) {
            if (isset($available[$key])) {
                $channels[] = ['key' => $key] + $available[$key] + ['url' => $this->item->shareUrl($key)];
            }
        }

        return $channels;
    }
}
