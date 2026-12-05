<section class="footer-tabs fixed bottom-0 z-50 h-(--footer-contact-height) w-full sm:hidden">
    <div class="footer-tabs-email bg-5 hover:bg-4 text-accent flex grid-cols-1 items-center justify-center py-3 hover:text-zinc-50">
        <a href="mailto:{{ config('eraCms.website.option.app.email') }}" class="">
            <i class="fas fw-bold fa-envelope"></i>
        </a>
    </div>
    <div class="footer-tabs-phone hover:bg-4 flex grid-cols-1 items-center justify-center bg-black py-3 hover:text-white">
        <a href="tel:{{ config('eraCms.website.option.app.phone') }}"><i class="fas fw-bold fa-phone"></i></a>
    </div>
</section>
