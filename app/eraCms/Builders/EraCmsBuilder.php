<?php

namespace App\eraCms\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @template TModel of Model
 *
 * @extends Builder<TModel>
 *
 * @method $this translatedContent()
 */
class EraCmsBuilder extends Builder
{
    public function status($status): static
    {
        return $this->where('is_active', $status);
    }

    public function active(): static
    {
        return $this->status(1);
    }

    public function inactive(): EraCmsBuilder
    {
        return $this->where('is_active', '!=', 1)->orWhereNull('is_active');
    }

    public function published(): static
    {
        return $this->active();
    }

    public function publishedTranslated(): static
    {
        return $this->published()->translatedContent();
    }

    /**
     * Find a record by its slug in one language.
     *
     * The locale is required on purpose: an empty one makes the translation
     * scope drop its language filter (Scopes.php:98), which matches the slug in
     * any translation — the removed legacy behaviour.
     */
    public function findBySlug(string $slug, string $locale)
    {
        if (isset($this->model->translatedAttributes)
            && method_exists($this->model, 'isAttributeTranslatable')
            && method_exists($this->model, 'getByTranslationSlug')
            && $this->model->isAttributeTranslatable('slug')) {
            return $this->model->getByTranslationSlug($slug, $locale);
        }

        return $this->model->where('slug', '=', $slug)->first();
    }

    public function sorted($order = 'ASC', $field = 'sort'): EraCmsBuilder
    {
        return $this->published()->orderBy($field, $order);
    }

    public function listed($order = 'ASC', $field = 'sort'): EraCmsBuilder
    {
        return $this->active()->orderBy($field, $order)->orderBy('id');
    }

    public function notExpired(): EraCmsBuilder
    {
        return $this->active()->whereDate('expired_at', '=>', date('Y-m-d'));
    }

    /**
     * A published collection in the negotiated language, in a total order.
     *
     * The tie-break on the primary key is the part that is easy to drop and
     * hard to notice: `sort` is nullable on every table, and without it MySQL
     * guarantees nothing between two queries, so a client paging through can
     * see one record twice and miss another (R39). Keeping it here means the
     * six collections that share this shape cannot fall out of step.
     *
     * Only for collections ordered by `sort`: news and courses order by date,
     * so they build their own query.
     */
    public function publicListing(): EraCmsBuilder
    {
        // Built on `sorted()` rather than on `publishedTranslated()`: both
        // apply `published()`, so composing them the other way emits
        // `where is_active = ? and is_active = ?`.
        return $this->sorted()
            ->translatedContent()
            ->orderBy('id');
    }
}
