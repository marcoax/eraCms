<div class="px-2">
    <div class="min-w-0 flex flex-col gap-6">
        <div>
            <h2 class="text-base">@lang('product_rules.discount_tab_title')</h2>
            <div>
                @lang('product_rules.discount_tab_content')
            </div>
            <h3>
                @lang('product_rules.full_price')
                {{ StoreHelper::formatPrice($article->price) }}
            </h3>
        </div>
        <div class="min-w-0">
            <product-discount-box
                :product="{{ Js::from($article->load('price_rules')) }}"
                :rules="{{ Js::from(\App\Models\PriceRuleType::resourceList()) }}"
            />
        </div>
    </div>
</div>
