@props(['errors' => [], 'status' => null])

@if ($errors)
    <div role="alert" class="flex items-start gap-3 rounded-2xl border border-accent bg-feedback-error px-4 py-3.5 text-[15px] text-feedback-error-foreground">
        <x-ui.icon name="exclamation-circle" class="mt-0.5 shrink-0" aria-hidden="true" />
        <ul class="m-0 list-none p-0">
            @foreach ($errors as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($status)
    <div role="status" class="flex items-start gap-3 rounded-2xl bg-feedback-success px-4 py-3.5 text-[15px] text-feedback-success-foreground">
        <x-ui.icon name="check-circle" class="mt-0.5 shrink-0" aria-hidden="true" />
        <span>{{ $status }}</span>
    </div>
@endif
