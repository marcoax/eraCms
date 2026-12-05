<?php

namespace App\Console\Commands\Support\ModuleBuilder;

enum ModuleFieldType: string
{
    case String = 'string';
    case Text = 'text';
    case Html = 'html';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case Date = 'date';
    case Datetime = 'datetime';
    case PublicationDate = 'publicationDate';
    case Email = 'email';
    case Image = 'image';
    case Document = 'document';
    case BelongsTo = 'belongsTo';

    public function formObject(): string
    {
        return match ($this) {
            self::String => 'InputObject',
            self::Text => 'TextAreaObject',
            self::Html => 'WysiwygObject',
            self::Integer, self::Decimal => 'NumberObject',
            self::Boolean => 'CheckBoxObject',
            self::Date, self::Datetime, self::PublicationDate => 'DatePickerObject',
            self::Email => 'EmailObject',
            self::Image => 'FileManagerObject',
            self::Document => 'MediaDocUploadObject',
            self::BelongsTo => 'RelationObject',
        };
    }

    /**
     * The name a field of this type must have, or null when the spec chooses it: the Cover Image
     * is the `image_media_id` column `Mediable` reads, the publication date the column the builder filters.
     */
    public function fixedName(): ?string
    {
        return match ($this) {
            self::Image => 'image',
            self::PublicationDate => 'published_at',
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    public function options(): array
    {
        return match ($this) {
            self::Decimal => ['precision', 'scale'],
            self::BelongsTo => ['model', 'domain'],
            default => [],
        };
    }
}
