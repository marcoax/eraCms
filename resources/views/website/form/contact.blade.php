<div class="contact-card">
    @if (session('success'))
        <div class="contact-alert contact-alert--success" role="status">
            <x-ui.icon name="check-circle" class="fa-fw" />
            <p>{{ session('success') }}</p>
        </div>
    @else
        @if ($errors->any())
            <div class="contact-alert contact-alert--error" role="alert">
                <x-ui.icon name="times-circle" class="fa-fw" />
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <x-website.ui.form method="post" action="{{ url_locale('contacts') }}" class="contact-form">
            @if (isset($product))
                <div class="contact-form__product">
                    <x-website.ui.input
                        type="hidden"
                        value="{{ $product->id }}"
                        for="request_product_id"
                        placeholder="{{ __('website.product_code') }}"
                    />
                    {!! __('website.message.product_request') !!}
                    <mark>{{ $product->title }}</mark>
                </div>
            @endif
            <div class="contact-form__field">
                <x-website.ui.input for="name" placeholder="{{ __('website.name') }}" label="{{ __('website.name') }}" required />
            </div>
            <div class="contact-form__field">
                <x-website.ui.input for="surname" placeholder="{{ __('website.surname') }}" label="{{ __('website.surname') }}" required />
            </div>
            <div class="contact-form__field">
                <x-website.ui.input type="email" for="email" placeholder="{{ __('website.email') }}" label="{{ __('website.email') }}" required />
            </div>
            <div class="contact-form__field">
                <x-website.ui.input for="phone" placeholder="{{ __('website.phone') }}" label="{{ __('website.phone') }}" required />
            </div>
            <div class="contact-form__field">
                <x-website.ui.input for="company" placeholder="{{ __('website.employer') }}" label="{{ __('website.employer') }}" />
            </div>
            <div class="contact-form__field">
                <x-website.ui.input for="subject" placeholder="{{ __('website.subject') }}" label="{{ __('website.subject') }}" required />
            </div>
            <div class="contact-form__field contact-form__wide">
                <label for="message">{{ __('website.message_email') }} *</label>
                <x-website.ui.textarea for="message" placeholder="{{ __('website.message_email') }} *" rows="6" required />
            </div>
            <x-website.widgets.privacy-message class="contact-form__privacy contact-form__wide" />
            <div class="contact-form__actions contact-form__wide">
                <button type="submit" class="btn-pill btn-pill-accent">{{ __('website.send') }}</button>
            </div>
        </x-website.ui.form>
    @endif
</div>

@section('headerjs')
    @parent
    @include('website.partials.widgets_captcha')
@endsection
@section('footerjs')
    @parent
    @if (EraFeatures::hasSetting('captcha_site'))
        <script>
            $(function () {
                validateCaptcha('{{ EraFeatures::getSetting('captcha_site') }}', 'contact', 'form-contact');
            });
        </script>
    @endif
@endsection
