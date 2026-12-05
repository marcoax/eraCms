<?php

namespace App\eraCms\Admin\FormProcessing;

use Illuminate\Support\Facades\Auth;

final class AdminUserTracker
{
    private const string GUARD = 'admin';

    public function __construct(private readonly AdminFormWriteContext $context) {}

    public function trackAuthor(): void
    {
        $model = $this->context->model;

        if (! $model->exists && $this->isFillable('created_by')) {
            $model->setAttribute('created_by', Auth::guard(self::GUARD)->user()->id);
        }

        if ($this->isFillable('updated_by')) {
            $model->setAttribute('updated_by', Auth::guard(self::GUARD)->user()->id);
        }
    }

    private function isFillable(string $field): bool
    {
        return in_array($field, $this->context->model->getFillable(), true);
    }
}
