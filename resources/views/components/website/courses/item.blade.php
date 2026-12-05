@props(['course'])

<article class="course-item">
    <div class="course-item__date">
        @if ($course->date_start)
            <span class="course-item__day">{{ $course->date_start->format('d') }}</span>
            <span class="course-item__range">{{ $course->dateRange() }}</span>
        @endif
        @if ($course->category)
            <span class="course-item__category">{{ $course->category->title }}</span>
        @endif
    </div>
    <div class="course-item__body">
        <h2 class="course-item__title">{{ $course->title }}</h2>
        @if ($course->subtitle)
            <p class="course-item__subtitle">{{ $course->subtitle }}</p>
        @endif
        @if ($course->location)
            <span class="course-item__location">
                <x-ui.icon name="map" class="fa-fw" />
                {{ $course->location }}
            </span>
        @endif
        @if ($course->description)
            <div class="course-item__description">{!! $course->description !!}</div>
        @endif
    </div>
</article>
