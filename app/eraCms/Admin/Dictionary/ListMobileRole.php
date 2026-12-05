<?php

namespace App\eraCms\Admin\Dictionary;

/**
 * Where a list column appears in the mobile card a row becomes below 768px.
 *
 * A section sets it per column with `'mobile' => 'title'` (or `false` to hide the column on
 * mobile); a column without the key takes the default its type and key give it.
 */
enum ListMobileRole: string
{
    case MEDIA = 'media';

    case TITLE = 'title';

    case META = 'meta';

    /** A labelled switch or input under the summary: the only role an editable column can take. */
    case CONTROL = 'control';

    case HIDDEN = 'hidden';

    /**
     * @param  array<string, mixed>|string  $field
     */
    public static function forColumn(array|string $field, int|string $key): self
    {
        $column = is_array($field) ? (string) $key : $field;
        $type = is_array($field) ? ListFieldType::tryFrom((string) ($field['type'] ?? '')) : null;
        $configured = is_array($field) ? ($field['mobile'] ?? null) : null;

        $role = match (true) {
            $configured === false => self::HIDDEN,
            is_string($configured) => self::from($configured),
            in_array($type, [ListFieldType::IMAGE, ListFieldType::RELATION_IMAGE], true) => self::MEDIA,
            $type === ListFieldType::BOOLEAN => self::CONTROL,
            in_array($column, ['title', 'name'], true) => self::TITLE,
            $column === 'id' || $type === ListFieldType::RELATION => self::META,
            default => self::HIDDEN,
        };

        // A summary line is plain text: an input or a switch there would exist twice in the row.
        $isInteractive = in_array($type, [ListFieldType::BOOLEAN, ListFieldType::EDITABLE], true);

        return $isInteractive && ! in_array($role, [self::CONTROL, self::HIDDEN], true) ? self::CONTROL : $role;
    }
}
