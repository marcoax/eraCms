<?php

namespace App\eraCms\Admin\Helpers;

use function config;
use function trans;

trait HasSeoFields
{
    protected array $seoAdminField = [];

    public function getSeoAdminFields(): array
    {
        $this->seoAdminField['seo_title'] = [
            'type' => 'seo_string',
            'required' => false,
            'hidden' => 0,
            'label' => trans('admin.seo.title'),
            'display' => 1,
            'max' => (int) config('seotools.lara_setting.title'),
            'section' => 'seo',
        ];

        $this->seoAdminField['seo_description'] = [
            'type' => 'seo_text',
            'size' => 600,
            'h' => 300,
            'hidden' => 0,
            'label' => trans('admin.seo.description'),
            'cssClass' => 'no',
            'display' => 1,
            'max' => (int) config('seotools.lara_setting.description'),
            'section' => 'seo',
        ];

        $this->seoAdminField['seo_no_index'] = [
            'type' => 'boolean',
            'required' => false,
            'hidden' => 0,
            'label' => trans('admin.seo.no-index'),
            'display' => 1,
            'switch' => true,
            'is_full_component' => true,
            'section' => 'seo',
        ];

        return $this->seoAdminField;
    }
}
