<?php

namespace App\eraCms\Builders;

use App\Models\News;
use Illuminate\Database\Eloquent\Builder;

class NewsBuilder extends EraCmsBuilder
{
    use FiltersByPublicationDate;

    public function latestPublished(int $limit = 5): mixed
    {
        return $this->findPublished()->limit($limit);
    }

    public function published(): static
    {
        return $this->active()->publicationDateReached()->translatedContent();
    }

    /**
     * News already filters by translated content in published(), for the website
     * as well as the API, so the V1 scope adds nothing here (R22/R23).
     */
    public function publishedTranslated(): static
    {
        return $this->published();
    }

    public function findPublished(): EraCmsBuilder|NewsBuilder
    {
        return $this->published()->latestByPublicationDate();
    }

    public function findByTag($tag): Builder|NewsBuilder
    {
        return $this->whereRelation('tags', 'slug', 'like', '%'.$tag.'%');
    }

    public function itemList($tag, $limit = null)
    {
        $limit ?? config('eraCms.website.option.pagination.news_index');

        return $this->findPublished()
            ->when($tag, function ($query, $tag) {
                return $query->findByTag($tag);
            })->paginate($limit);
    }

    public function findByTags($tag): void
    {
        $tag = 'laravel';

        News::whereHas('tags', function ($query) use ($tag) {
            $query->where('slug', 'like', '%'.$tag.'%');
        });

        News::whereRelation('tags', 'slug', 'like', '%'.$tag.'%');
    }
}
