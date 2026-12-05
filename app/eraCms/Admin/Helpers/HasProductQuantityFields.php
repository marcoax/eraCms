<?php

namespace App\eraCms\Admin\Helpers;

trait HasProductQuantityFields
{
    /**
     * @param  bool  $inheritsFromProduct  a variant: an empty min, max or step uses its product's value
     */
    public function getProductQuantityFields(bool $inheritsFromProduct = false): array
    {
        $hintPrefix = $inheritsFromProduct ? 'admin.message.variant_' : 'admin.message.';
        $limitValidation = $inheritsFromProduct ? 'nullable|integer|min:0' : 'required|integer|min:0';

        $productQuantityFields['quantity'] = [
            'type' => 'integer',
            'required' => true,
            'default_value' => 0,
            'label' => __('admin.label.quantity'),
            'hidden' => 0,
            'display' => 1,
            'validation' => 'required|integer|min:0',
            'cssClassElement' => 'col-span-12 sm:col-span-9 lg:col-span-4',
            'row-item' => 'start',
        ];

        $productQuantityFields['quantity_step'] = [
            'type' => 'integer',
            'required' => false,
            'default_value' => $inheritsFromProduct ? null : 1,
            'label' => trans('admin.label.quantity_step'),
            'extraMsg' => trans($hintPrefix.'quantity_step_hint'),
            'hidden' => 0,
            'display' => 1,
            'validation' => $limitValidation,
            'cssClassElement' => 'col-span-12 md:col-span-4',
            'row-item' => 'stop',
        ];

        $productQuantityFields['min_quantity'] = [
            'type' => 'integer',
            'required' => false,
            'default_value' => $inheritsFromProduct ? null : 1,
            'label' => __('admin.label.min_quantity'),
            'extraMsg' => __($hintPrefix.'min_quantity_hint'),
            'hidden' => 0,
            'display' => 1,
            'validation' => $limitValidation,
            'cssClassElement' => 'col-span-12 sm:col-span-9 lg:col-span-4',
            'row-item' => 'start',
        ];

        $productQuantityFields['max_quantity'] = [
            'type' => 'integer',
            'required' => false,
            'default_value' => null,
            'label' => trans('admin.label.max_quantity'),
            'extraMsg' => trans($hintPrefix.'max_quantity_hint'),
            'hidden' => 0,
            'display' => 1,
            'validation' => 'nullable|integer|min:0',
            'cssClassElement' => 'col-span-12 md:col-span-4',
            'row-item' => 'stop',
        ];

        return $productQuantityFields;
    }
}
