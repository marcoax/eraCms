<?php

namespace App\eraCms\Api\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * @see https://jsonapi.org/format/#errors
 */
class JsonApiError
{
    /**
     * Human-readable details that are safe to expose, by status code.
     *
     * Laravel's own messages may name model classes and file paths, so the
     * statuses listed here never reuse the exception message.
     *
     * @var array<int, string>
     */
    private const SAFE_DETAIL_KEYS = [
        401 => 'api.errors.authentication_required',
        403 => 'api.errors.access_denied',
        404 => 'api.errors.resource_not_found',
    ];

    /**
     * Reads the current locale for `Content-Language` — set it before calling.
     */
    public static function from(Response $response, Throwable $e): JsonResponse
    {
        $status = $response->getStatusCode();
        $jsonResponse = new JsonResponse(
            ['errors' => self::errorObjects($status, $e)],
            $status,
        );

        $jsonResponse->headers = clone $response->headers;
        $jsonResponse->headers->remove('Content-Length');
        $jsonResponse->headers->set('Content-Type', 'application/vnd.api+json');
        $jsonResponse->headers->set('Content-Language', app()->getLocale());

        return $jsonResponse;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function errorObjects(int $status, Throwable $e): array
    {
        if ($e instanceof ValidationException) {
            return self::validationErrorObjects($status, $e);
        }

        return [array_filter([
            'status' => (string) $status,
            'title' => self::title($status),
            'detail' => self::detail($status, $e),
            // A rejected query parameter is pointed at by name, not by a document pointer.
            'source' => $e instanceof UnsupportedQueryParameterException ? ['parameter' => $e->parameter] : null,
            'meta' => self::debugMeta($e),
        ])];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function validationErrorObjects(int $status, ValidationException $e): array
    {
        $errors = [];

        foreach ($e->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $errors[] = [
                    'status' => (string) $status,
                    'title' => self::title($status),
                    'detail' => $message,
                    'source' => ['pointer' => '/data/attributes/'.$field],
                ];
            }
        }

        return $errors;
    }

    /**
     * The standard HTTP reason phrase: stable from occurrence to occurrence,
     * as the spec requires of `title`.
     */
    private static function title(int $status): string
    {
        return Response::$statusTexts[$status] ?? 'Error';
    }

    private static function detail(int $status, Throwable $e): ?string
    {
        if ($status >= 500) {
            return (string) __('api.errors.internal_server');
        }

        return isset(self::SAFE_DETAIL_KEYS[$status])
            ? (string) __(self::SAFE_DETAIL_KEYS[$status])
            : ($e->getMessage() ?: null);
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function debugMeta(Throwable $e): ?array
    {
        if (! config('app.debug')) {
            return null;
        }

        return [
            'exception' => $e::class,
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ];
    }
}
