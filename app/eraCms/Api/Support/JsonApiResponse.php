<?php

namespace App\eraCms\Api\Support;

use App\eraCms\Tools\ErrorCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Symfony\Component\HttpFoundation\Response;

trait JsonApiResponse
{
    use ApiValidationTrait,JsonApiParserRequest;

    public mixed $error = '';

    protected string $error_code = '';

    protected mixed $message = '';

    protected string $status = 'KO';

    /** @var mixed */
    protected $data = null;

    /** @var mixed */
    protected $meta = null;

    protected string $last_update = '';

    protected int $httpStatus = Response::HTTP_OK;

    protected bool $enableLog = true;

    /** @var array<string, mixed> */
    protected $responseBag = [];

    /** @var bool */
    protected $legacy = true;

    /**
     * Laravel may reuse the controller; reset at dispatch, not between chained response builders.
     *
     * @param  string  $method
     * @param  array<string, mixed>  $parameters
     */
    public function callAction(mixed $method, mixed $parameters): mixed
    {
        $this->error = '';
        $this->error_code = '';
        $this->message = '';
        $this->status = 'KO';
        $this->data = null;
        $this->meta = null;
        $this->last_update = '';
        $this->httpStatus = Response::HTTP_OK;
        $this->responseBag = [];

        return $this->{$method}(...array_values($parameters));
    }

    public function getError(): mixed
    {
        return $this->error;
    }

    /**
     * @param  mixed  $code
     */
    public function errorCode($code): static
    {
        $this->error_code = $code;

        return $this;
    }

    /**
     * @return $this
     */
    public function setError(mixed $error): static
    {
        $this->error = $error;

        return $this;
    }

    /**
     * @param  mixed  $message
     * @return $this
     */
    public function setMsg($message): static
    {
        $this->message = $message;

        return $this;
    }

    /**
     * @param  string  $status
     * @return $this
     */
    public function setStatus($status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * @param  mixed  $data
     * @return $this
     */
    public function setData($data): static
    {
        $this->data = $data;

        return $this;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    /**
     * @param  mixed  $meta
     * @return $this
     */
    public function setMeta($meta): static
    {
        $this->meta = $meta;

        return $this;
    }

    public function getMeta(): mixed
    {
        return $this->meta;
    }

    /**
     * @return $this
     */
    public function setHttpStatus(int $httpStatus): static
    {
        $this->httpStatus = $httpStatus;

        return $this;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function apiResponse(): JsonResponse
    {

        $this->responseBag['status'] = $this->getStatus();

        if ($this->legacy) {

            $this->responseBag['error_code'] = $this->error_code;
            $this->responseBag['msg'] = $this->message;
        }
        $this->responseBag['error'] = $this->getError();

        $this->responseBag['message'] = $this->message;
        $this->responseBag['server_time'] = date('Y-m-d H:i:s');
        if ($this->getMeta() != '') {
            $this->responseBag['meta'] = $this->getMeta();
        }
        $this->responseBag['data'] = $this->getData();

        return response()->json($this->responseBag, $this->getHttpStatus());
    }

    /**
     * @param  mixed  $data
     * @return $this
     */
    public function addItemToResponseBag(string $key, $data)
    {

        $this->responseBag[$key] = $data;

        return $this;

    }

    public function responseWithSuccess(mixed $message = null): JsonResponse
    {
        $this->setStatus('OK');
        if ($message) {
            $this->setMsg($message);
        }

        return $this->apiResponse();
    }

    /**
     * @param  mixed  $code
     */
    public function responseWithNotFound(string $message = '', $code = null): JsonResponse
    {
        $this->setHttpStatus(Response::HTTP_BAD_REQUEST);

        $message = ($message)
            ?:
            __('api.errors.item_not_found');
        $code = ($code)
            ?: ErrorCodes::DataNotFound;

        $this->responseWithError($message, $code);

        return $this->apiResponse();
    }

    /**
     * @param  string  $message
     * @return $this
     */
    public function responseSuccess($message = ''): static
    {
        $this->setStatus('OK');
        if ($message) {
            $this->setMsg($message);
        }

        return $this;
    }

    public function responseWithError(string $message = '', mixed $code = null): JsonResponse
    {
        $this->setStatus('KO');
        $this->setHttpStatus(422);
        if (isset($this->errors)) {
            $this->setError($this->errors);
        }
        $code = ($code) ?: ErrorCodes::InvalidParameters;

        $this->errorCode($code)->errorLogger($message);
        if ($message) {
            $this->setMsg($message);
        }

        return $this->apiResponse();
    }

    /**
     * @param  string  $message
     * @param  int|null  $code
     * @return $this
     */
    public function responseNotFound($message = '', $code = null): static
    {
        $this->setHttpStatus(Response::HTTP_BAD_REQUEST);
        $message = ($message)
            ?:
            __('api.errors.item_not_found');
        $code = ($code)
            ?: ErrorCodes::DataNotFound;
        $this->responseWithError($message, $code);

        return $this;
    }

    /**
     * @return $this
     */
    public function responseWithInvalidData(): static
    {
        $this->responseWithError(__('api.errors.invalid_data'));

        return $this;
    }

    public function responseAsUnauthorized(): JsonResponse
    {
        return response()->json(['error' => __('api.errors.unauthorized')], Response::HTTP_UNAUTHORIZED);
    }

    /**
     * @param  mixed  $code
     * @param  string  $description
     * @param  string  $title
     * @param  mixed  $meta
     * @return $this
     */
    public function addValidationError($code, $description = '', $title = '', $meta = '')
    {
        $error['code'] = $code;
        $error['title'] = $title;
        $error['description'] = $description;
        if ($meta) {
            $error['validation'] = $meta;
        }
        $this->setError($error);

        return $this;
    }

    public function responseWithValidationError(): JsonResponse
    {
        $this->setHttpStatus(Response::HTTP_UNPROCESSABLE_ENTITY);

        return $this->responseWithError();
    }

    /**
     * @param  string  $message
     */
    public function errorLogger($message = ''): void
    {
        if ($this->isEnableLog()) {
            $message .= $this->message;
            Log::error('Api ['.Request::fullUrl().'] '.$message.':'.print_r(Request::all(), true));
        }
    }

    /**
     * @param  bool  $enableLog
     * @return $this
     */
    public function setEnableLog($enableLog): static
    {
        $this->enableLog = $enableLog;

        return $this;
    }

    public function isEnableLog(): bool
    {
        return $this->enableLog;
    }
}
