<?php

namespace App\eraCms\Domain\Admin;

/**
 * A Generated Field of an admin section, resolved against the section model.
 *
 * The endpoint that produces the value takes the section and the field name, and
 * reads the recipe (kind, length, uniqueness) from the `componentData` the model
 * declares in `getFieldSpec()`: what the client asks for is which field it is
 * completing, never what to produce.
 *
 * The declared recipe never says what a unique value is checked against: `resolve()`
 * fills that in, pointing the check at the section model and at the column the field
 * itself fills, so a `code` field checks `code`.
 */
final readonly class AdminGeneratedField
{
    private const COMPONENT_NAME = 'generator-input-component';

    /**
     * @param  array<string, mixed>  $recipe
     */
    private function __construct(public array $recipe) {}

    /**
     * The field, or null when the section does not exist, the field is not a
     * Generated Field, or it is closed to the admin user.
     */
    public static function resolve(string $section, string $field): ?self
    {
        $context = AdminSectionContext::forSection($section);

        if ($context === null) {
            return null;
        }

        $model = $context->model();

        if (! method_exists($model, 'getFieldSpec')) {
            return null;
        }

        $spec = ((array) $model->getFieldSpec())[$field] ?? null;

        if (! is_array($spec) || data_get($spec, 'componentName') !== self::COMPONENT_NAME || ! cmsUserValidateRoles($spec)) {
            return null;
        }

        return new self(array_merge((array) data_get($spec, 'componentData', []), [
            'model' => $context->modelName(),
            'field' => $field,
        ]));
    }
}
