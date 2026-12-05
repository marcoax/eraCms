<section class="course-list">
    @forelse ($upcomingCourses() as $course)
        <x-website.courses.item :course="$course" />
    @empty
        <div class="course-empty">
            <span class="course-empty__dot" aria-hidden="true"></span>
            <p>{{ __('No courses are scheduled at this time') }}</p>
        </div>
    @endforelse
</section>
