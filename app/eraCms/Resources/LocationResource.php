<?php

namespace App\eraCms\Resources;

use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * JSON:API contract for locations — the company's public venues, the
 * same data the website already prints through `LocationPresenter::display()`.
 *
 * Served as a leaf: `Location::parents()` is a `belongsTo` whose derived key is
 * `parents_id` and `Location::countries()` one whose derived key is
 * `country_id`, neither of which exists on `locations`. Both are reported as
 * suspected bugs; declaring a relationship on top of a broken relation would
 * only publish the breakage.
 *
 * No `permalink` either, for the same reason: `LocationPresenter::getPermalink()`
 * builds the path from `trans('routes.location')`, a key that exists in neither
 * language file, so today it resolves to the literal `/en/routes.location`.
 * `slug` is served instead, and the URL can join the contract once the website
 * has a real location route.
 *
 * `slug` and the seo pair are resolved dynamically on the translation rather
 * than declared on the model, so they need the same annotations NewsResource
 * carries for PHPStan to see them.
 *
 * @property-read string|null $slug
 * @property-read string|null $seo_title
 * @property-read string|null $seo_description
 *
 * @mixin Location
 */
class LocationResource extends JsonApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'info' => $this->info,
            'slug' => $this->slug,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'full_address' => $this->full_address,
            'street' => $this->street,
            'number' => $this->number,
            'zip_code' => $this->zip_code,
            'city' => $this->city,
            'province' => $this->province,
            'country_code' => $this->country_code,
            'phone' => $this->phone,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'vat' => $this->vat,
            'link' => $this->link,
            // Decimals arrive from MySQL as strings; a coordinate is a number.
            // Guarded because a cast would turn a missing point into 0,0, which
            // is a real place off the coast of Africa.
            'lat' => $this->lat === null ? null : (float) $this->lat,
            'lng' => $this->lng === null ? null : (float) $this->lng,
            'doc' => $this->doc ? $this->getDocUrl() : null,
            'image' => $this->getImageUrl(),
            'thumbnail' => $this->thumbnailUrl(),
            'is_active' => (bool) $this->is_active,
            'sort' => $this->sort,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
