<?php

namespace App\eraCms\Domain\Media;

use App\Models\Media;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Mediable
{
    use ImagePresenter;
    use UploadedFilePresenter;

    /**
     * @return BelongsTo<Media, $this>
     */
    public function imageMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id', 'id');
    }

    public function hasImageMedia(): bool
    {
        return $this->imageMedia()->exists();
    }

    /**
     * @return MorphMany<Media, $this>
     */
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'model')->chaperone('owner');
    }

    /**
     * @return MorphMany<Media, $this>
     */
    public function gallery(): MorphMany
    {
        return $this->media()->where('collection_name', 'images');
    }

    /**
     * @return MorphMany<Media, $this>
     */
    public function docs(): MorphMany
    {
        return $this->media()->where('collection_name', 'docs');
    }

    /**
     * @return MorphMany<Media, $this>
     */
    public function docsLocale(): MorphMany
    {
        return $this->docs()->whereRaw('(lang="'.app()->getLocale().'" or lang is null)');
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function docMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'doc_media_id', 'id');
    }

    public function hasDocMedia(): bool
    {
        return $this->docMedia()->exists();
    }

    /**
     * The published gallery images in display order, the selection the website
     * galleries render. Read it as `$item->publishedGallery`: the relation loads
     * once per model, and once per collection under automatic eager loading.
     *
     * @return MorphMany<Media, $this>
     */
    public function publishedGallery(): MorphMany
    {
        return $this->gallery()->sorted();
    }

    /**
     * Whether the published gallery, optionally narrowed to one media category,
     * has an image. Reads the loaded `publishedGallery`, no query of its own.
     */
    public function hasGallery(?int $category_id = null): bool
    {
        return $this->publishedGallery
            ->when($category_id, fn ($gallery) => $gallery->where('media_category_id', $category_id))
            ->isNotEmpty();
    }

    public function getDocUrl(): string
    {
        $folder = data_get($this->getFieldSpec(), 'doc.folder') ? data_get($this->getFieldSpec(), 'doc.folder').'/' : '';

        return ma_get_doc_from_repository($folder.$this->doc);
    }

    public function hasVideo(): bool
    {
        return $this->video ?? false;
    }

    public function getVideoUrl(): string
    {
        return $this->hasVideo() ? ma_get_video_from_repository($this->video) : '';
    }
}
