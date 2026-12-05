@extends('admin.service')
@section('content')
    <main class="flex min-h-screen flex-col">
        <div class="mx-auto my-auto flex w-[90vw] max-w-[440px] flex-col items-center gap-6 py-12">
            <x-admin.ui.logo class="h-[30px]" />
            <div class="card w-full gap-6 p-6 sm:p-10">
                @if (session('status'))
                    <x-ui.alert class="alert-success flex items-center gap-2 text-center">
                        <x-ui.icon name="check-circle" class="fa-2x shrink-0" aria-hidden="true" />
                        <div class="wrap-anywhere">{{ session('status') }}</div>
                    </x-ui.alert>
                @endif
                @if ($errors->has('email'))
                    <x-ui.alert class="alert-danger flex items-center gap-2 text-center">
                        <x-ui.icon name="times-circle" class="fa-2x shrink-0" aria-hidden="true" />
                        <div class="wrap-anywhere">{{ $errors->first('email') }}</div>
                    </x-ui.alert>
                @endif
                <form class="flex flex-col gap-6" role="form" method="POST" data-submit-loading action="{{ route('admin_send_reset') }}">
                    {{ csrf_field() }}
                    <input
                        id="email"
                        type="email"
                        class="form-control h-[44px]"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="E-Mail Address"
                        required
                    />
                    <button type="submit" class="btn btn-login group">
                        {{ trans('message.password_sent_reset_link') }}
                        <span class="hidden group-disabled:inline"><x-ui.icon name="circle-notch" class="fa-spin" aria-hidden="true" /></span>
                    </button>
                    <a class="text-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring" href="{{ route('admin_login') }}"> Back to login</a>
                </form>
            </div>
        </div>
        @include('admin.footer')
    </main>
@endsection
