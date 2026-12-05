<x-eracms_social-header-component class="flex w-full items-center justify-center">
    <div class="social-login-title md:mt-6">{{ $label }}</div>
</x-eracms_social-header-component>
<x-eracms_social-items-component class="mb-10 flex flex-col gap-3 text-center lg:flex lg:flex-row lg:justify-between">
    <x-eracms_social-button-component
        :provider="'facebook'"
        class="btn-facebook"
        :redirectTo="data_get($attributes, 'redirectTo')"
    >
        <x-slot name="icon">
            <i class="fab fa-facebook"></i>
        </x-slot>
    </x-eracms_social-button-component>
    <x-eracms_social-button-component
        :provider="'google'"
        class="btn-google"
        :redirectTo="data_get($attributes, 'redirectTo')"
    >
        <x-slot name="icon">
            <i class="fab fa-google"></i>
        </x-slot>
    </x-eracms_social-button-component>
</x-eracms_social-items-component>
