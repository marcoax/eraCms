<?php

namespace App\eraCms\Domain\Admin\PlaceholderContent;

/**
 * How long the long text fields of a Placeholder Content are; short fields follow their own limit.
 */
enum PlaceholderContentSize: string
{
    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';

    /**
     * The words of a long text field, from `eraCms.admin.placeholder_content.sizes`.
     */
    public function words(): int
    {
        return max(1, (int) config('eraCms.admin.placeholder_content.sizes.'.$this->value));
    }
}
