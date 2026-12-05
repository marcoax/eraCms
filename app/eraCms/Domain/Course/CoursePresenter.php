<?php

namespace App\eraCms\Domain\Course;

trait CoursePresenter
{
    /**
     * The course date window in the given format, by default the site date
     * format, or null when the course has no start date. A single-day course
     * collapses to one date rather than repeating it on both sides of the
     * separator.
     *
     * It lives here rather than in `DatePresenter` because it names two
     * columns: `News` shares that trait and has no date window.
     */
    public function dateRange(?string $format = null): ?string
    {
        $format ??= config()->string('eraCms.website.option.date_format');

        if ($this->date_start === null) {
            return null;
        }

        $start = $this->date_start->format($format);
        $end = $this->date_end?->format($format);

        if ($end === null || $end === $start) {
            return $start;
        }

        return $start.' - '.$end;
    }
}
