@props(['title', 'wide' => false, 'compactTitle' => false])

<section class="auth-page bg-page px-3 pt-8 pb-14 md:px-6 md:pt-18 md:pb-30" aria-labelledby="auth-page-title">
    <div @class(['mx-auto grid gap-5 md:gap-6', 'max-w-[560px]' => $wide, 'max-w-[480px]' => ! $wide])>
        <header class="grid gap-3 text-center">
            <p class="eyebrow text-accent">{{ __('message.reserved_area') }}</p>
            <h1 id="auth-page-title" @class(['auth-page-title', 'auth-page-title--compact' => $compactTitle])>{{ $title }}</h1>
            @isset($description)
                <p class="m-0 text-ink-750">{{ $description }}</p>
            @endisset
        </header>
        <div class="auth-page-card rounded-3xl bg-surface p-5 md:rounded-[28px] md:p-9">
            {{ $slot }}
        </div>
        {{ $footer ?? '' }}
    </div>
</section>
