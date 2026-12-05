@if (EraFeatures::hasSetting('GA_CODE'))
<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id={!! EraFeatures::getSetting('GA_CODE') !!}"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag() {
        dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', '{!! EraFeatures::getSetting('GA_CODE') !!}', { anonymizeIp: true });
</script>
@endif
