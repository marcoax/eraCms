<?php

namespace App\eraCms\Domain\Social;

trait SocialPresenter
{
    public function linkHref(): string
    {
        return $this->hasEmailLink() ? 'mailto:'.$this->link : (string) $this->link;
    }

    public function opensInNewTab(): bool
    {
        return ! $this->hasEmailLink();
    }

    public function hasStackedIcon(): bool
    {
        return str_contains((string) $this->icon, ',');
    }

    private function hasEmailLink(): bool
    {
        return filter_var($this->link, FILTER_VALIDATE_EMAIL) !== false;
    }
}
