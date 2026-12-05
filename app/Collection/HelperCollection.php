<?php

namespace App\Collection;

use App\eraCms\Website\Facades\EraFeatures;
use Illuminate\Database\Eloquent\Collection;

class HelperCollection extends Collection
{
    public function _invoke() {}

    public function sortByFeatures(string $features): HelperCollection|\Illuminate\Support\Collection
    {
        return $this->sortBy(EraFeatures::getFeature($features));
    }

    public function sortByFeaturesDesc(string $features): HelperCollection|\Illuminate\Support\Collection
    {
        return $this->sortByDesc(EraFeatures::getFeature($features));
    }
}
