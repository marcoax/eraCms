@extends('admin.service')
@section('content')
    <main class="flex min-h-screen flex-col">
        <div class="mx-auto my-auto flex w-[90vw] max-w-[440px] flex-col items-center gap-6 py-12">
            <x-admin.ui.logo class="h-[30px]" />
            <div class="card w-full gap-6 p-6 sm:p-10">
                @include('shared.notification')
                <form class="flex flex-col gap-6" role="form" method="POST" data-submit-loading action="{{ route('admin_reset') }}">
                    {{ csrf_field() }}
                    <input type="hidden" name="token" value="{{ $token }}" />
                    <input
                        id="email"
                        type="email"
                        class="form-control h-[44px]"
                        name="email"
                        value="{{ old('email', $email) }}"
                        autocomplete="email"
                        placeholder="E-Mail Address"
                        required
                        autofocus
                    />
                    <base-password
                        id="password"
                        class="form-control h-[44px]"
                        name="password"
                        placeholder="{{ __('website.password') }}"
                        autocomplete="new-password"
                        :clearable="false"
                        :error='@json($errors->first("password"))'
                        required
                    ></base-password>
                    <div>
                        <base-password
                            id="password-confirm"
                            class="form-control h-[44px]"
                            name="password_confirmation"
                            placeholder="{{ __('message.password_confirm') }}"
                            autocomplete="new-password"
                            :clearable="false"
                            :error='@json($errors->first("password_confirmation"))'
                            required
                        ></base-password>
                        <p class="mt-3">{{ \App\eraCms\Tools\PasswordRules::message() }}</p>
                    </div>
                    <button type="submit" class="btn btn-login group">
                        Reset Password
                        <span class="hidden group-disabled:inline"><x-ui.icon name="circle-notch" class="fa-spin" aria-hidden="true" /></span>
                    </button>
                    <a class="text-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring" href="{{ route('admin_login') }}"> Back to login</a>
                </form>
            </div>
        </div>
        @include('admin.footer')
    </main>
@endsection
