<?php

namespace App\eraCms\Admin\FormProcessing;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final readonly class AdminRelationsSaver
{
    public function __construct(private AdminFormWriteContext $context) {}

    public function saveRelations(): void
    {
        $model = $this->context->model;

        foreach ($this->context->multipleRelations() as $field => $spec) {
            $spec = collect($spec);
            $method = $this->saveMethod($field, $spec);

            if (! method_exists($model, $method)) {
                continue;
            }

            if ($spec->has('roles') && ! auth_user('admin')->hasRole($spec->get('roles'))) {
                continue;
            }

            $abilityMethod = $method.'Ability';

            if (method_exists($model, $abilityMethod) && ! $model->{$abilityMethod}($this->context->input($field))) {
                continue;
            }

            $model->{$method}($this->context->input($field));
        }
    }

    /**
     * @param  Collection<string,mixed>  $spec
     */
    private function saveMethod(string $field, $spec): string
    {
        return $spec->has('relationSaveMethod')
            ? $spec->get('relationSaveMethod')
            : 'save'.ucfirst(Str::plural($field));
    }
}
