<?php

namespace App\eraCms\Tools\Ai;

use Illuminate\Http\Client\RequestException;
use RuntimeException;
use Throwable;

/**
 * The AI provider refused the request, failed or timed out. The SDK exception is
 * deliberately not kept as the previous one: its request and response may echo the
 * API key, and a reported chain reaches the log. `context()` keeps the diagnosis.
 */
class AiGenerationFailedException extends RuntimeException
{
    /**
     * The SDK error kind is its short class name, never derived from a provider message.
     *
     * @param  array{provider: string, status?: int, error_type?: string|int, error_code?: string|int}  $diagnosis
     */
    public function __construct(string $message, private readonly array $diagnosis, public readonly ?string $sdkErrorKind = null)
    {
        parent::__construct($message);
    }

    /**
     * Only the provider, the HTTP status and the provider's `error.type` / `error.code`:
     * never a message body or a header.
     */
    public static function fromSdk(string $provider, Throwable $exception): self
    {
        $response = self::requestException($exception)?->response;
        $errorType = $response?->json('error.type');
        $errorCode = $response?->json('error.code');

        return new self('The ['.$provider.'] AI provider failed: '.class_basename($exception).'.', array_filter([
            'provider' => $provider,
            'status' => $response?->status(),
            'error_type' => is_string($errorType) || is_int($errorType) ? $errorType : null,
            'error_code' => is_string($errorCode) || is_int($errorCode) ? $errorCode : null,
        ], fn (mixed $value): bool => $value !== null), class_basename($exception));
    }

    /**
     * @return array{provider: string, status?: int, error_type?: string|int, error_code?: string|int}
     */
    public function context(): array
    {
        return $this->diagnosis;
    }

    /**
     * The HTTP failure the SDK exception wraps, if any: the SDK turns a 429, 402 or
     * 5xx into its own exception with the RequestException as previous.
     */
    private static function requestException(Throwable $exception): ?RequestException
    {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof RequestException) {
                return $current;
            }
        }

        return null;
    }
}
