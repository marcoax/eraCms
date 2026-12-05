<?php

namespace App\eraCms\Searchable;

trait SearchableQueryStringParameters
{
    /**
     * @param  array<int, string>  $allowedParameters
     */
    private function getSearchQueryStringParameters(array $allowedParameters): string
    {
        parse_str(parse_url(url()->previous(), PHP_URL_QUERY) ?? '', $refererParameters);

        return $this->extractAllowedQueryStringParameters($allowedParameters, array_replace($refererParameters, request()->query()));
    }

    public function extractAllowedQueryStringParameters(array $allowedParameters, array $requestParameters = [], bool $prependQuestionMark = true): string
    {

        if (empty($requestParameters)) {
            $requestParameters = request()->query();
        }

        $parametersToPassAlong = array_filter($requestParameters, function ($key) use ($allowedParameters) {
            return in_array($key, $allowedParameters);
        }, ARRAY_FILTER_USE_KEY);

        $queryString = http_build_query($parametersToPassAlong);
        if ($queryString != '' && $prependQuestionMark) {
            $queryString = "?$queryString";
        }

        return $queryString;
    }
}
