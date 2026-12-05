@if (EraFeatures::hasSetting('captcha_site'))
    <script src='https://www.google.com/recaptcha/api.js?hl={{ get_locale() }}&render={{ EraFeatures::getSetting('captcha_site') }}'></script>
@endif
