<script type="text/javascript">
    var _iub = _iub || [];
    _iub.csConfiguration = {
        ccpaAcknowledgeOnDisplay: true,
        consentOnContinuedBrowsing: false,
        countryDetection: true,
        enableCcpa: true,
        floatingPreferencesButtonDisplay: 'anchored-center-left',
        invalidateConsentWithoutLog: true,
        siteId: @js(EraFeatures::getIubendaSite()),
        perPurposeConsent: true,
        cookiePolicyId: @js((int) EraFeatures::getIubendaCode(get_locale())),
        lang: "{{ LaravelLocalization::getCurrentLocale() }}",
        whitelabel: true,

        banner: {
            acceptButtonCaptionColor: '#FFFFFF',
            acceptButtonColor: '#0073CE',
            acceptButtonDisplay: true,
            backgroundColor: '#FFFFFF',
            closeButtonRejects: true,
            customizeButtonCaptionColor: '#4D4D4D',
            customizeButtonColor: '#DADADA',
            customizeButtonDisplay: true,
            explicitWithdrawal: true,
            listPurposes: true,
            position: 'float-bottom-center',
            rejectButtonCaptionColor: '#FFFFFF',
            rejectButtonColor: '#0073CE',
            rejectButtonDisplay: true,
            textColor: '#000000',
        },
    };
</script>

<script type="text/javascript" src="//cdn.iubenda.com/cs/ccpa/stub.js"></script>
<script type="text/javascript" src="//cdn.iubenda.com/cs/iubenda_cs.js" charset="UTF-8" async></script>
