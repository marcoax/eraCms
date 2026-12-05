<?php

namespace App\eraCms\Api\Support;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A query parameter the endpoint does not understand: an unknown `filter[...]`
 * key, `sort` alias or `include` relationship, or one the operator may not read.
 *
 * Rendered by `JsonApiError` as a 422 whose `source.parameter` names the
 * offending parameter. The detail is the same whatever the cause, so a hidden
 * or role-denied field cannot be told from one that does not exist.
 */
class UnsupportedQueryParameterException extends HttpException
{
    public function __construct(public readonly string $parameter)
    {
        parent::__construct(422, (string) __('api.errors.unsupported_query_parameter'));
    }
}
