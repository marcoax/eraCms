@if (session('success'))
    <x-ui.alert class="alert-success alert-dismissible flex items-center gap-2">
        <x-ui.icon name="check-circle" class="fa-2x shrink-0" aria-hidden="true" />
        <div class="wrap-anywhere">{{ session('success') }}</div>
    </x-ui.alert>
@endif
@if (isset($errors) && $errors?->any())
    <x-ui.alert class="alert-danger alert-dismissible flex items-center gap-2">
        <x-ui.icon name="times-circle" class="fa-2x shrink-0" aria-hidden="true" />
        <div class="wrap-anywhere">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    </x-ui.alert>
@endif
@if (session('error'))
    <x-ui.alert class="alert-danger alert-dismissible flex items-center gap-2">
        <x-ui.icon name="times-circle" class="fa-2x shrink-0" aria-hidden="true" />
        <div class="wrap-anywhere">
            @foreach ((array) session('error') as $errorLine)
                <p>{{ $errorLine }}</p>
            @endforeach
        </div>
    </x-ui.alert>

@endif
@if (session('warning'))
    <x-ui.alert class="alert-warning alert-dismissible flex items-center gap-2">
        <x-ui.icon name="exclamation-triangle" class="fa-2x shrink-0" aria-hidden="true" />
        <p class="wrap-anywhere">{{ session('warning') }}</p>
    </x-ui.alert>
@endif
@if (session('status'))
    <x-ui.alert class="alert-info alert-dismissible flex items-center gap-2">
        <x-ui.icon name="info-circle" class="fa-2x shrink-0" aria-hidden="true" />
        <p class="wrap-anywhere">{{ session('status') }}</p>
    </x-ui.alert>
@endif
