<?php

namespace App\eraCms\Domain\Media;

use App\eraCms\Tools\StringHelper;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait MediaPresenter
{
    /**
     * @return Attribute<string, never>
     */
    protected function preview(): Attribute
    {
        return new Attribute(
            get: fn (mixed $value, array $attributes): string => era_image_url($attributes['file_name'] ?? null, config('eraCms.image.medium')),
        );
    }

    /**
     * @return Attribute<string, never>
     */
    protected function previewThumb(): Attribute
    {
        return new Attribute(
            get: fn (mixed $value, array $attributes): string => ! empty($attributes['file_name'])
                ? era_image_url($attributes['file_name'], config('eraCms.image.admin'))
                : '',
        );
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function category(): Attribute
    {
        return new Attribute(
            get: fn (): ?string => $this->media_category?->title,
        );
    }

    public function url()
    {
        switch ($this->collection_name) {
            case 'images':
                return ma_get_image_from_repository($this->file_name);
            case 'docs':
                return ma_get_doc_from_repository($this->file_name);
        }
    }

    public function path()
    {
        switch ($this->collection_name) {
            case 'images':
                return ma_get_image_path_from_repository($this->file_name);
            case 'docs':
                return ma_get_doc_path_from_repository($this->file_name);
        }
    }

    public function getFileSize()
    {
        return StringHelper::humanReadableFileSize($this->size);
    }

    /**
     * The file extension in upper case, as a document badge shows it (`PDF`),
     * or null when the file name has none.
     */
    public function fileExtension(): ?string
    {
        $extension = pathinfo((string) $this->file_name, PATHINFO_EXTENSION);

        return $extension === '' ? null : strtoupper($extension);
    }

    public function fileTypeIcon(): string
    {
        return match (strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION))) {
            'pdf' => 'file-pdf',
            'doc' => 'file-word',
            'zip' => 'file-zipper',
            default => 'file-lines',
        };
    }
}
