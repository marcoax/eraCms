<?php

namespace App\eraCms\Resources;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * JSON:API contract for courses.
 *
 * Course is not translatable: the columns on `courses` are the content, so R08
 * does not apply and R22 reduces to the publication flag alone.
 *
 * @mixin Course
 */
class CourseResource extends JsonApiResource
{
    /**
     * Only served when the client asks for them with `?include=`.
     * R13: the value is a Resource class, never a model.
     */
    public array $relationships = [
        'category' => CategoryResource::class,
    ];

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'date_start' => $this->isoDate('date_start'),
            'date_end' => $this->isoDate('date_end'),
            'duration' => $this->duration,
            'timetable' => $this->timetable,
            // A free-text venue on `courses`, unrelated to the Location model.
            'location' => $this->location,
            'link' => $this->link,
            'image' => $this->getImageUrl(),
            'thumbnail' => $this->thumbnailUrl(),
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
