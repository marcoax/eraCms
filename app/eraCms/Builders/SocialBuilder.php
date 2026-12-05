<?php

namespace App\eraCms\Builders;

class SocialBuilder extends EraCmsBuilder
{
    public function getSocialList()
    {
        $cachedKey = 'active_social_list';
        if ($this->model->hasCacheByKey($cachedKey)) {
            return $this->model->getCacheByKey($cachedKey);
        } else {
            $settingObj = $this->sorted()->get();
            $this->model->setCacheByKey($cachedKey, $settingObj);

            return $settingObj;
        }

    }
}
