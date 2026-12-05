<?php

namespace App\eraCms\Admin\Controllers\Api;

use App\eraCms\Api\Support\JsonApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApiController extends Controller
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
    use JsonApiResponse;

    protected Request $request;

    private int $limit = 5;

    /**
     * @return int
     */
    public function getLimit()
    {
        return $this->limit = ($this->request->has('limit')) ?: $this->limit;
    }

    public function validator(Request $request, $action): mixed
    {
        return Validator::make(
            $request->all(),
            config('eraCms.api.validation.'.$action)
        );
    }
}
