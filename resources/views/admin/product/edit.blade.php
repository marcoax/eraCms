@extends('admin.common.edit-form', ['editFormAction' => '', 'editBlockTabs' => false, 'editConfiguredTabTriggers' => false])

@section('edit-specific-tab-triggers')
    @if ($article->id)
        @if (StoreFeatures::hasAdvancedProduct())
            <tabs-trigger value="combinations_tab">
                <x-ui.icon name="asterisk" set="fa" /> {{ trans('admin.label.combinations_tab') }}
            </tabs-trigger>
        @endif
        <tabs-trigger value="discount_tab">
            <x-ui.icon name="percent" set="fa" /> {{ trans('product_rules.discount_tab') }}
        </tabs-trigger>
    @endif
@endsection

@section('edit-specific-tab-panels')
    @if ($article->id)
        @if (StoreFeatures::hasAdvancedProduct())
            <tabs-content value="combinations_tab" force-mount>
                @include('admin.product.combinations')
            </tabs-content>
        @endif
        <tabs-content value="discount_tab" force-mount>
            @include('admin.product.discount')
        </tabs-content>
    @endif
@endsection
