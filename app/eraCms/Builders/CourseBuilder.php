<?php

namespace App\eraCms\Builders;

class CourseBuilder extends EraCmsBuilder
{
    public function upcoming(): EraCmsBuilder
    {
        return $this->active()->where('date_start', '>=', today())->orderBy('date_start')->orderBy('id');
    }

    public function byCategory(int $categoryId): static
    {
        return $this->where('category_id', $categoryId);
    }
}
