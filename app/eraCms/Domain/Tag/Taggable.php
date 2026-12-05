<?php

namespace App\eraCms\Domain\Tag;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

trait Taggable
{
    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function saveTags(?array $tagIds): void
    {
        if (! empty($tagIds)) {
            $this->syncTags($tagIds);
        } else {
            $this->detachTags();
        }
    }

    /**
     * @param  array  $tagIds  - array of tag ids to sync
     */
    private function syncTags(array $tagIds): void
    {
        $tagIds = array_filter($tagIds);
        $this->tags()->sync($tagIds);
    }

    private function detachTags(): void
    {
        $this->tags()->detach();
    }

    public function getSlugsToStringAttribute(): ?string
    {
        return $this->tags->implode('slug', ' ');
    }
}
