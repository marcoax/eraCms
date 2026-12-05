@props([
    'caption',
    'item',
])
<div class="grid-item {{ $item->slugs_to_string }}">
    <a href="{{ $item->getPermalink() }}" class="project-card">
        @if ($item->video)
            <div class="project-card__media dotsd">
                <span class="project-card__play" aria-hidden="true">▶</span>
            </div>
        @elseif ($item->image)
            <img
                src="{{ era_image_url($item->image, config('eraCms.image.masonry'), $item->getMediaFolder()) }}"
                class="project-card__media"
                alt="{{ $item->title }}"
            />
        @else
            <div class="project-card__media dots"></div>
        @endif
        <div class="project-card__body">
            <span class="project-card__category">{{ $caption }}</span>
            <span class="project-card__title">{{ $item->title }}</span>
        </div>
    </a>
</div>
