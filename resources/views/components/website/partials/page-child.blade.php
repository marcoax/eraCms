@if ($children->isNotEmpty())
    <section {{ $attributes->merge(['class' => 'page-section']) }}>
        <div class="home-container flex flex-col gap-3 md:gap-4">
            @foreach ($children as $child)
                <a name="#{{ $child->slug }}"></a>
                <div id="{{ $child->slug }}" class="page-child grid gap-5 md:gap-10 lg:grid-cols-2 lg:items-center">
                    <div class="page-article__media {{ $loop->even ? 'lg:order-1' : 'lg:order-2' }}">
                        <x-website.partials.page-media-block :item="$child" />
                    </div>
                    <div class="page-prose flex flex-col gap-3 px-2 pb-2 md:px-4 {{ $loop->even ? 'lg:order-2' : 'lg:order-1' }}">
                        @if ($child->subtitle != '')
                            <p class="eyebrow text-accent">{!! $child->subtitle !!}</p>
                        @endif
                        <h2 class="page-child__title">{!! $child->title !!}</h2>
                        <div>{!! $child->description !!}</div>
                        @if ($child->doc)
                            <a target="_new" class="download btn-pill btn-pill-outline gap-2 self-start" href="{{ ma_get_doc_from_repository($child->doc) }}">
                                <i class="fa fa-download" aria-hidden="true"></i>
                                {!! trans("website.download") !!}
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
