{{-- The tab shares the edit card with the page sidebar: columns follow the container, not the viewport. --}}
<div class="@container">
    <div class="grid grid-cols-1 gap-5 @6xl:grid-cols-[minmax(0,1fr)_300px] @6xl:grid-rows-[auto_1fr] @6xl:items-start">
        <div class="flex flex-col gap-1 @6xl:col-start-1">
            <h2 class="text-[15px] font-semibold text-foreground">{{ __('product_variants.product.edit.combinations_tab_title') }}</h2>
            <div class="text-sm text-muted-foreground">{!! __('product_variants.product.edit.combinations_tab_content') !!}</div>
        </div>
        <div class="flex min-w-0 flex-col gap-2.5 @6xl:col-start-2 @6xl:row-span-2 @6xl:row-start-1">
            <h3 class="m-0 px-1 text-xs font-medium tracking-[0.04em] text-muted-foreground uppercase">{{ __('product_variants.attributes') }}</h3>
            <product-attribute-groups />
        </div>
        {{-- Variant rows load later; additions and deletions are already persisted. --}}
        <div class="min-w-0 @6xl:col-start-1" data-unsaved-lazy>
            <product-variants-box
                :product="{{ Illuminate\Support\Js::from($article) }}"
                :field-errors="{{ Illuminate\Support\Js::from(isset($errors) ? $errors->getMessages() : []) }}"
                :submitted="{{ Illuminate\Support\Js::from(old('variant', [])) }}"
            />
        </div>
    </div>
</div>
