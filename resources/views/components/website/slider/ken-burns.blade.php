<div class="home-container pt-1 md:pt-2">
    <div class="ken-burns dotsd rounded-card text-white md:rounded-card-lg">
        @foreach ($slides() as $index => $slide)
            <section data-background="{{ era_image_url($slide->image, config('eraCms.image.large'), $slide->getMediaFolder()) }}">
                @if ($loop->count > 1)
                    <p class="m-0 font-mono text-[11px] tracking-[.1em] text-ink-200 uppercase md:text-xs">
                        {{ sprintf('%02d — %02d', $loop->iteration, $loop->count) }}
                    </p>
                @endif
                <div class="flex items-center gap-2.5 font-mono text-xs tracking-[.08em] uppercase md:text-sm">
                    <span class="dot-bullet"></span>
                    <div>{!! $slide->description !!}</div>
                </div>
                <h1 class="home-title-hero">{!! $slide->title !!}</h1>
                <div class="flex w-full flex-col gap-3 md:w-auto md:flex-row">
                    <x-website.ui.button :item="$slide" class="btn-pill btn-pill-light w-full md:w-auto" />
                    @if ($videoUrl)
                        <a href="{{ $videoUrl }}" target="_blank" rel="noopener" class="btn-pill btn-pill-outline-light w-full md:w-auto">
                            {{ trans('website.watch_video') }}
                        </a>
                    @endif
                </div>
            </section>
        @endforeach
    </div>
</div>
@once
    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/2.1.3/TweenMax.min.js"></script>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function () {
                HTMLElement.prototype.makeBurns = makeBurns;
                for (slider of document.getElementsByClassName('ken-burns')) {
                    slider.makeBurns();
                }

                function makeBurns() {
                    // Initialize
                    let sections = this.getElementsByTagName('section'),
                        background = document.createElement('div');

                    // Create background div
                    for (section of sections) {
                        let img = document.createElement('img');
                        img.setAttribute('src', section.dataset.background);
                        background.appendChild(img);
                        TweenLite.set(section, { perspective: 600 });
                    }

                    background.setAttribute('class', 'background');
                    this.appendChild(background);

                    let backgroundImages = background.getElementsByTagName('img');

                    // Burns timeline
                    const burnsDuration = 15,
                        displacement = '25%';

                    new TimelineMax({
                        repeat: -1,
                    })
                        .set(background, { transformOrigin: 'right' })
                        .to(background, burnsDuration, {
                            scale: 1.25,
                            ease: Linear.easeNone,
                        })
                        .to(background, burnsDuration, {
                            x: '25%',
                            ease: Linear.easeNone,
                        })
                        .set(background, { x: '0%', transformOrigin: 'left' })
                        .to(background, burnsDuration, {
                            scale: 1,
                            ease: Linear.easeNone,
                        });

                    // Slider
                    const transitionTime = 2,
                        timeout = 5,
                        translationAmount = 150;

                    let current = 0;

                    for (var i = 0; i < backgroundImages.length; i++) {
                        let alpha = i === current ? 1 : 0,
                            z = i === current ? 0 : translationAmount,
                            filter = i === current ? 'blur(0)' : 'blur(4px)';
                        TweenLite.set(backgroundImages[i], { autoAlpha: alpha });
                        TweenLite.set(sections[i].children, { autoAlpha: alpha, z: z, filter: filter });
                    }

                    function goTo(index) {
                        if (index === current) return false;

                        new TimelineLite({
                            onComplete: autoPlay,
                        })
                            .to(backgroundImages[current], transitionTime, {
                                autoAlpha: 0,
                                ease: Linear.easeNone,
                            })
                            .to(
                                backgroundImages[index],
                                transitionTime,
                                {
                                    autoAlpha: 1,
                                    ease: Linear.easeNone,
                                },
                                0,
                            )
                            .staggerTo(
                                sections[current].children,
                                transitionTime,
                                {
                                    autoAlpha: 0,
                                    z: translationAmount,
                                    filter: 'blur(4px)',
                                    autoRound: false,
                                    ease: Power2.easeIn,
                                },
                                transitionTime / 10,
                                0,
                            )
                            .staggerTo(
                                sections[index].children,
                                transitionTime,
                                {
                                    autoAlpha: 1,
                                    z: 0,
                                    filter: 'blur(0)',
                                    autoRound: false,
                                    ease: Back.easeOut,
                                },
                                transitionTime / 10,
                            );

                        current = index;
                    }

                    function autoPlay() {
                        let nextIndex = current + 1 > backgroundImages.length - 1 ? 0 : current + 1;
                        TweenLite.delayedCall(timeout, goTo, [nextIndex]);
                    }

                    autoPlay();
                }
            });
        </script>
    @endpush
@endonce
