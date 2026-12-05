<?php

namespace App\eraCms\Tools;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/**
 * A title may carry a `<br>` typed in the CMS to break a heading line. The page
 * heading, the search page and the hero and `<h1>` of the full-image-header
 * template render headingTitle(); breadcrumb, menu and `<title>` take the title
 * without tags.
 *
 * @mixin Model
 */
trait TitlePresenter
{
    /**
     * The title escaped for a heading, with `<br>` as the only markup let through.
     */
    public function headingTitle(): HtmlString
    {
        $escaped = e((string) $this->title);

        return new HtmlString(preg_replace('/&lt;br\s*\/?&gt;/i', '<br>', $escaped) ?? $escaped);
    }

    public function plainTitle(): string
    {
        return StringHelper::withoutTags($this->title);
    }
}
