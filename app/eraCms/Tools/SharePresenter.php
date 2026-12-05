<?php

namespace App\eraCms\Tools;

use App\eraCms\SeoTools\PageMetaContent;
use Illuminate\Database\Eloquent\Model;

/**
 * The URLs that share a page on a social channel, built from its permalink
 * and its title without tags. The website share widget decides which
 * channels to offer; this trait only knows how each one shares.
 *
 * @mixin Model
 * @mixin PageMetaContent
 */
trait SharePresenter
{
    /**
     * The share URL for a channel key of `eraCms.website.option.share`; null
     * for `copy_link`, which copies the permalink, and for unknown keys.
     */
    public function shareUrl(string $channel): ?string
    {
        $permalink = $this->getPermalink();

        return match ($channel) {
            'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url='.urlencode($permalink),
            'facebook' => 'https://www.facebook.com/sharer.php?u='.urlencode($permalink),
            'email' => 'mailto:?subject='.rawurlencode($this->plainTitle()).'&body='.rawurlencode($permalink),
            default => null,
        };
    }
}
