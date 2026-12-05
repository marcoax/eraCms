<?php

namespace App\eraCms\Tools\ValueObject\Form;

/**
 * A link the site button resolves: a full http(s) URL or the id of a page (`page_link`).
 */
class LinkObject extends InputObject
{
    public function __construct(int $hidden = 0)
    {
        parent::__construct(hidden: $hidden, extraMsg: __('admin.help.field_link'));

        $this->validation = ['nullable', 'page_link'];
    }
}
