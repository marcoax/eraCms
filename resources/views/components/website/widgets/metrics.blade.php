<div id="counter" class="counter grid grid-cols-2 gap-3 md:gap-4 lg:grid-cols-4">
    @foreach ($getItems() as $counter)
        <div class="counter-item flex flex-col justify-between gap-6 rounded-[20px] bg-surface p-5 md:min-h-[220px] md:gap-10 md:rounded-card md:p-8">
            <span class="font-mono text-xs text-ink-600 md:text-[13px]">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
            <div class="flex flex-col gap-1.5 md:gap-2">
                <div
                    class="counter-number running"
                    id="counter_{{ $counter->id }}"
                    data-count="{{ $counter->value }}"
                    data-unit="{{ $counter->unit }}"
                >
                    0
                </div>
                <div class="counter-title">{{ $counter->title }}</div>
            </div>
        </div>
    @endforeach
</div>

@section('footerjs')
    <script type="text/javascript">
        let a = 0;
        window.addEventListener('scroll', function () {
            const counter = document.getElementById('counter');
            const oTop = counter.offsetTop - window.innerHeight;

            if (a === 0 && window.scrollY > oTop) {
                document.querySelectorAll('.counter-number').forEach(function (el) {
                    const countTo = parseInt(el.getAttribute('data-count'), 10);
                    const unit = el.getAttribute('data-unit') || '';
                    let start = 0;
                    const duration = 2000;
                    const startTime = performance.now();

                    el.classList.add('running');

                    function animateCount(currentTime) {
                        const elapsed = currentTime - startTime;
                        const progress = Math.min(elapsed / duration, 1);
                        const easedProgress = 0.5 - Math.cos(progress * Math.PI) / 2; // easing: swing

                        el.textContent = Math.floor(start + (countTo - start) * easedProgress);

                        if (progress < 1) {
                            requestAnimationFrame(animateCount);
                        } else {
                            el.textContent = countTo + unit;
                            el.classList.remove('running');
                        }
                    }
                    requestAnimationFrame(animateCount);
                });

                a = 1;
            } else if (window.scrollY < oTop - 100) {
                document.querySelectorAll('.counter-number').forEach(function (el) {
                    el.textContent = 0;
                });
                a = 0;
            }
        });
    </script>
@endsection
