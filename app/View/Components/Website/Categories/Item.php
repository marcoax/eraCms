<?php

namespace App\View\Components\Website\Categories;

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\View;

class Item extends Component
{
    public ?string $imageUrl;

    public string $excerpt;

    /**
     * The card's meta line: its position in the catalogue, then the product count.
     */
    public string $meta;

    public function __construct(public Category $category, public int $position = 1, public bool $featured = false)
    {
        $this->imageUrl = $category->image
            ? era_image_url($category->image, config($featured ? 'eraCms.image.medium' : 'eraCms.image.defaults'), $category->getMediaFolder())
            : null;
        $this->excerpt = Str::limit(trim(strip_tags((string) $category->description)), $featured ? 160 : 90);
        $this->meta = implode(' · ', array_filter([
            sprintf('%02d', $position),
            $featured
                ? trans('website.product.main_category')
                : trans_choice('website.product.products_count', (int) $category->products_count, ['count' => (int) $category->products_count]),
        ]));
    }

    public function render(): View
    {
        return view('components.website.categories.item');
    }
}
