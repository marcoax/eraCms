@extends('admin.service')
@section('content')
    @php($mosaicIcons = config('eraCms.admin.option.login-mosaic', []))
    <main class="flex min-h-screen flex-col bg-primary lg:grid lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
        <div class="relative h-[17rem] shrink-0 overflow-hidden px-6 pt-14 text-primary-foreground lg:h-auto lg:px-12 lg:py-11">
            {{-- White logo on the accent; in dark theme the accent is light, so the logo turns dark like `--primary-foreground`. --}}
            <img
                class="relative z-10 h-[26px] w-auto lg:h-[30px] dark:brightness-0"
                src="{{ asset(config('eraCms.admin.path.assets').'cms/images/logo-white.svg') }}"
                alt="{{ config('eraCms.admin.option.title') }}"
            />
            {{-- Tiles light up one at a time, in a scattered order; `motion-safe:` keeps them still with reduced motion. --}}
            <div
                class="absolute top-10 -left-8 grid -rotate-8 grid-cols-[repeat(5,76px)] gap-2.5 lg:top-[110px] lg:-right-[60px] lg:left-auto lg:grid-cols-[repeat(5,104px)] lg:gap-3.5"
                style="--mosaic-duration: {{ count($mosaicIcons) * 1.6 }}s"
                aria-hidden="true"
            >
                @foreach ($mosaicIcons as $icon)
                    <div
                        class="grid size-[76px] place-items-center rounded-[18px] bg-primary-foreground/12 text-[20px] motion-safe:animate-mosaic-tile lg:size-[104px] lg:rounded-[22px] lg:text-[26px]"
                        style="animation-delay: {{ ($loop->index * 7) % $loop->count * 1.6 }}s"
                    >
                        <x-ui.icon :name="$icon" />
                    </div>
                @endforeach
            </div>
        </div>
        <div class="relative -mt-7 flex flex-1 flex-col gap-8 rounded-t-[28px] bg-card px-6 pt-7 lg:mt-0 lg:rounded-none lg:px-12 lg:pt-11">
            <div class="mb-auto flex w-full max-w-[360px] flex-col gap-6 self-center lg:mt-auto">
                <h1 class="m-0 text-[26px] font-semibold text-foreground lg:text-[28px]">@lang('message.sign_in')</h1>
                @if (count($errors) > 0)
                    <x-ui.alert class="alert-danger m-0 flex items-center gap-2">
                        <x-ui.icon name="times-circle" class="shrink-0" aria-hidden="true" />
                        <div class="wrap-anywhere">
                            @foreach ($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </x-ui.alert>
                @endif
                <form class="flex flex-col gap-5" method="post" data-submit-loading>
                    {!! csrf_field() !!}
                    <div>
                        <label class="form-label" for="email">@lang('admin.label.email')</label>
                        <input
                            id="email"
                            type="email"
                            class="form-control h-[44px]"
                            name="email"
                            value="{{ old('email') }}"
                            autocomplete="email"
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        />
                        @error('email')
                            <p id="email-error" class="mt-1 text-destructive">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <base-password
                            id="password"
                            class="form-control h-[44px]"
                            name="password"
                            label="{{ __('message.password') }}"
                            placeholder=""
                            autocomplete="current-password"
                            :clearable="false"
                            :error='@json($errors->first("password"))'
                        ></base-password>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-x-2">
                        <div class="form-check">
                            <input type="checkbox" name="remember" class="form-check-input" id="remember" />
                            <label class="form-check-label flex min-h-[44px] items-center" for="remember">
                                @lang('message.remember_me')
                            </label>
                        </div>
                        <a
                            class="flex min-h-[44px] items-center font-medium text-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            href="{{ route('admin_reset') }}"
                        >
                            @lang('message.password_forgot_your')
                        </a>
                    </div>
                    <button type="submit" class="btn btn-login group">
                        @lang('message.sign_in')
                        <span class="group-disabled:hidden"><x-ui.icon name="arrow-right" aria-hidden="true" /></span>
                        <span class="hidden group-disabled:inline"><x-ui.icon name="circle-notch" class="fa-spin" aria-hidden="true" /></span>
                    </button>
                </form>
            </div>
            @include('admin.footer')
        </div>
    </main>
@endsection
