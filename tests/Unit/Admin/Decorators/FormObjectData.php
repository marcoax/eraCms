<?php

namespace Tests\Unit\Admin\Decorators;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\MediaDiskType;
use App\eraCms\Admin\Dictionary\MediaType;
use App\eraCms\Tools\Media\MediaUploadConstraints;
use App\Models\Country;
use App\Models\State;

class FormObjectData
{
    public static function EmailData(array $option = []): array
    {

        $default_option = [
            'type' => FormInputType::EMAIL->value,
            'required' => true,
            'hidden' => 0,
            'label' => trans('admin.label.email'),
            'placeholder' => trans('admin.label.email'),
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'validation' => ['required', 'Between:3,64', 'Email', 'is_unique'],
            'readonly' => false,
        ];

        return array_merge($default_option, $option);
    }

    public static function IdData(array $option = []): array
    {
        $default_option = [
            'type' => FormInputType::value(FormInputType::INTEGER),
            'pkey' => 1,
            'required' => true,
            'label' => trans('admin.label.id'),
            'hidden' => 1,
            'display' => 0,
        ];

        return array_merge($default_option, $option);
    }

    public static function Input(array $option = []): array
    {
        $default_option = [
            'type' => FormInputType::STRING->value,
            'required' => false,
            'hidden' => 0,
            'label' => trans('admin.label.title'),
            'placeholder' => trans('admin.label.title'),
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'readonly' => false,
        ];

        return array_merge($default_option, $option);
    }

    public static function TextArea(array $option = []): array
    {
        $default_option = [
            'type' => 'text',
            'required' => false,
            'hidden' => 0,
            'label' => 'test',
            'placeholder' => 'test placeholder',
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'cssClassElement' => '',
            'cssClassElementModal' => '',
            'cssClass' => '',
        ];

        return array_merge($default_option, $option);
    }

    public static function Wysiwyg(array $option = []): array
    {
        $default_option = [
            'type' => 'text',
            'required' => false,
            'hidden' => 0,
            'label' => __('admin.label.description'),
            'placeholder' => __('admin.label.description'),
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'cssClassElement' => '',
            'cssClassElementModal' => '',
            'cssClass' => 'wysiwyg',
        ];

        return array_merge($default_option, $option);
    }

    public static function Date(array $option = []): array
    {

        $default_option = [
            'type' => 'date',
            'required' => false,
            'hidden' => 0,
            'label' => trans('admin.label.date'),
            'placeholder' => trans('admin.label.date'),
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'format' => 'd-m-Y',
            'cssClass' => '',
            'validation' => ['nullable', 'date_format:d-m-Y'],
            'config' => ['dateFormat' => 'd-m-Y'],
        ];

        return array_merge($default_option, $option);
    }

    public static function DateRange(array $option = []): array
    {

        $default_option = [
            'type' => 'component',
            'required' => true,
            'hidden' => 0,
            'label' => 'Date start',
            'placeholder' => 'Date',
            'display' => 1,
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'format' => 'd-m-Y',
            'cssClass' => 'datepicker',
            'validation' => [
                'date_start' => [
                    'required',
                    'date',
                ],
                'date_end' => [
                    'required',
                    'date',
                    'after_or_equal:date_start',
                ],
            ],
            'config' => ['dateFormat' => 'd-m-Y'],
        ];

        return array_merge($default_option, $option);
    }

    public static function Vue(array $option = []): array
    {
        $default_option = [
            'type' => FormInputType::value(FormInputType::VUE),
            'required' => false,
            'hidden' => 0,
            'display' => 1,
            'cssClassElement' => 'col-span-12 md:col-span-4',
            'validation' => [],
            'componentData' => [],
        ];

        return array_merge($default_option, $option);
    }

    public static function FileUpload(array $option = []): array
    {
        $default_option = [
            'type' => FormInputType::FILEUPLOAD->value,
            'required' => false,
            'hidden' => 0,
            'label' => 'Image',
            'display' => 1,
            'lang' => '',
            'extraMsg' => '',
            'hint' => '',
            'default_value' => '',
            'mediaType' => MediaType::Image->value,
            'disk' => MediaDiskType::Image->value,
            'folder' => 'company',
            'validation' => [
                'image',
                'mimes:jpeg,png,jpg,gif,webp',
                'max:2048',
                'dimensions:max_width=3000,max_height=3000',
            ],
            'accept' => 'image/jpeg,image/png,image/gif,image/webp',
            'uploadTexts' => admin_upload_texts(MediaUploadConstraints::images()),
        ];

        return array_merge($default_option, $option);
    }

    public static function Relation(array $option = []): array
    {
        $default_option = [
            'type' => FormInputType::value(FormInputType::RELATION),
            'model' => State::class,
            'foreign_key' => 'id',
            'label_key' => 'title',
            'order_field' => '',
            'relation_name' => '',
            'label' => trans('admin.label.title'),
            'display' => 1,
            'hidden' => 0,
            'required' => false,
            'multiple' => false,
            'filter' => [],
            'default_value' => '',
            'extraMsg' => '',
            'hint' => '',

        ];

        return array_merge($default_option, $option);
    }

    public static function TagModel(array $option = []): array
    {
        $default_option = [
            'id' => [
                'type' => 'integer',
                'required' => true,
                'hidden' => 1,
                'label' => 'ID',
                'display' => 0,
                'pkey' => true,
            ],
            'title' => [
                'type' => 'string',
                'required' => true,
                'hidden' => 0,
                'label' => 'Title',
                'placeholder' => 'Title',
                'display' => 1,
                'extraMsg' => '',
                'hint' => '',
                'default_value' => '',
                'readonly' => false,
            ],
            'slug' => [
                'type' => 'vue_component',
                'componentName' => 'clearable-input-component',
                'required' => false,
                'hidden' => 0,
                'display' => 1,
                'cssClassElement' => '',
                'label' => 'Slug',
                'validation' => [],
                'componentData' => [],
            ],
            'description' => [
                'type' => 'text',
                'required' => false,
                'hidden' => 0,
                'label' => 'Description',
                'placeholder' => 'Description',
                'display' => 1,
                'extraMsg' => '',
                'hint' => '',
                'default_value' => '',
                'cssClassElement' => '',
                'cssClassElementModal' => '',
                'cssClass' => '',
            ],
        ];

        return array_merge($default_option, $option);
    }

    public static function CompanyModel(array $option = []): array
    {
        $default_option = [
            'id' => [
                'type' => 'integer',
                'pkey' => 1,
                'required' => true,
                'label' => 'ID',
                'hidden' => 1,
                'display' => 0,
            ],
            'title' => [
                'type' => 'string',
                'required' => true,
                'hidden' => 0,
                'label' => 'Title',
                'placeholder' => 'Title',
                'display' => 1,
                'extraMsg' => '',
                'hint' => '',
                'default_value' => '',
                'readonly' => false,
            ],
            'logo' => [
                'type' => 'fileupload',
                'required' => false,
                'hidden' => 0,
                'label' => trans('admin.label.logo'),
                'display' => 1,
                'lang' => '',
                'extraMsg' => '',
                'hint' => '',
                'default_value' => '',
                'mediaType' => MediaType::Image->value,
                'disk' => MediaDiskType::Image->value,
                'folder' => 'company',
                'validation' => [
                    'image',
                    'mimes:jpeg,png,jpg,gif,webp',
                    'max:2048',
                    'dimensions:max_width=3000,max_height=3000',
                ],
                'accept' => 'image/jpeg,image/png,image/gif,image/webp',
                'uploadTexts' => admin_upload_texts(MediaUploadConstraints::images()),
            ],

            'code' => [
                'type' => 'string',
                'required' => false,
                'hidden' => 0,
                'label' => 'Code',
                'placeholder' => 'Code',
                'display' => 1,
                'extraMsg' => '',
                'hint' => '',
                'default_value' => '',
                'readonly' => false,
                'validation' => ['nullable', 'is_unique'],
            ],
            'country_code' => [
                'type' => 'relation',
                'model' => Country::class,
                'foreign_key' => 'iso_code',
                'label_key' => 'name',
                'order_field' => '',
                'relation_name' => '',
                'required' => false,
                'label' => 'Country',
                'hidden' => 0,
                'display' => 1,
                'multiple' => false,
                'filter' => [],
                'default_value' => '',
                'extraMsg' => '',
                'hint' => '',
            ],
            'is_active' => [
                'type' => FormInputType::value(FormInputType::BOOLEAN),
                'required' => false,
                'hidden' => 0,
                'label' => 'Active',
                'display' => 1,
                'default_value' => 0,
                'extraMsg' => '',
                'hint' => '',
                'extraParams' => true,
            ],
        ];

        return array_merge($default_option, $option);
    }
}
