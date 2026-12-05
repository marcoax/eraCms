@extends('admin.master')
@section('content')
    <?php

    use App\Models\Order;

    /** @var Order $article */
    $order = $article;
    ?>
    <x-admin.ui.action-bar :article="$article" :model="$model ?? ''" :section-config="$sectionConfig" :viewName="$view_name">
    </x-admin.ui.action-bar>
    <main id="edit-main" class="px-page pb-12">
        <h1>{{ __('store.order.number') }}: {{ $order->reference }}</h1>
        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_300px]">
            <div class="min-w-0">
                <div class="card min-w-0">
                    <admin-edit-tabs>
                        <tabs-list>
                            <tabs-trigger value="content_tab">
                                {{ __('store.order.number') }}: {{ $order->reference }} - {{ trans('store.order.date') }}: {{ $order->created_at->format('d-m-Y') }}
                            </tabs-trigger>
                        </tabs-list>
                        <tabs-content value="content_tab" force-mount>
                            <h2>
                                {{ __('admin.label.status') }}:
                                <span class="text-primary">{{ $order->status->title }}</span>
                            </h2>
                            <table class="" border="0" cellpadding="2" cellspacing="0" width="100%">
                                <tbody>
                                    <tr>
                                        <td width="45%">
                                            <x-eracms_store-address-component
                                                :address="$order->shipping_formatted_address"
                                                :label="trans('store.order.shipping')"
                                            />
                                        </td>
                                        <td width="10%"></td>
                                        <td width="45%">
                                            <x-eracms_store-address-component
                                                :address="$order->billing_formatted_address"
                                                :label="trans('store.order.billing')"
                                            />
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                            <x-eracms_store-order-shipping-component :order="$order" />
                            <x-eracms_store-order-payment-component :order="$order" />
                            <h4 class="mt-2 mb-0">{{ __('store.cart.notes') }}:</h4>
                            {{ $order->notes }}
                            <hr class="my-2 border-white" />
                            <x-eracms_store-resume-component :order="$order" />
                        </tabs-content>
                    </admin-edit-tabs>
                </div>
            </div>
            <aside id="right-sidebar" class="order-first min-w-0 flex flex-col gap-4 lg:order-last" aria-label="{{ trans('admin.label.actions') }}">
                @includeFirst(['admin.'.strtolower($sectionConfig->modelName()).'.side_bar_action', 'admin.common.side_bar_action'])
            </aside>
        </div>
    </main>
    <div id="info" class="hidden"></div>

    @include('admin.helper.filemanager')

@endsection
