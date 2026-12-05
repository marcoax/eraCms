<?php

namespace App\eraCms\Resources;

use App\Models\Metric;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;

/**
 * JSON:API contract for metrics — the counters the website renders as
 * "N projects", "N years": `value` is the number, `unit` its suffix.
 *
 * No `slug`: the model declares one in `$sluggable`, but there is no column for
 * it on either table and it is not in `$translatedAttributes`, so R04 rules it
 * out as identity and R05 as an attribute.
 *
 * @mixin Metric
 */
class MetricResource extends JsonApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toAttributes(Request $request): array
    {
        return [
            'title' => $this->title,
            'value' => $this->value,
            'unit' => $this->unit,
            'is_active' => (bool) $this->is_active,
            'sort' => $this->sort,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
