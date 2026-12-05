<?php

namespace App\eraCms\Api\Support;

use Illuminate\Http\Request;

trait JsonApiParserRequest
{
    /** @var mixed */
    protected $apiData = '';

    /** @var mixed */
    protected $apiAttributes = '';

    /**
     * @param  Request  $request
     * @return $this
     */
    public function parserApiData($request)
    {
        $data = json_decode($request->getContent());
        $this->apiData = $data->data;

        return $this;
    }

    /**
     * @param  Request  $request
     * @return $this
     */
    public function apiSetRequestAttributes($request)
    {
        $this->parserApiData($request);
        $this->apiAttributes = $this->apiData->attributes;

        return $this;
    }

    /**
     * @param  string  $attribute_name
     */
    public function apiGetRequestAttribute($attribute_name): mixed
    {
        return (isset($this->apiAttributes->{$attribute_name})) ? $this->apiAttributes->{$attribute_name} : null;
    }

    /**
     * @param  Request  $request
     */
    public function parserApiDataAsArray($request): mixed
    {
        $data = json_decode($request->getContent(), true);

        return $this->apiData = $data['data'] ?? $data;

    }
}
