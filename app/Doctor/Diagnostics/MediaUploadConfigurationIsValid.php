<?php

namespace App\Doctor\Diagnostics;

use App\eraCms\Tools\Media\MediaUploadConstraints;
use Laravel\Doctor\Diagnostic;
use Laravel\Doctor\Results\DiagnosticResult;
use Laravel\Doctor\Results\Message;
use Throwable;

class MediaUploadConfigurationIsValid extends Diagnostic
{
    public string $name = 'Media upload configuration is valid';

    public string $group = 'media';

    /**
     * Get the diagnostic's named message definitions.
     *
     * @return array<string, string|Message>
     */
    protected function messages(): array
    {
        return [
            'valid' => 'The image, avatar, document, and mixed upload policies are valid.',
            'invalid' => Message::make(
                summary: 'The media upload configuration is invalid.',
                remediation: 'Review `config/eraCms/media.php`: extension lists must not be empty, extensions must be allowed, and upload and image dimension limits must be positive integers.',
            ),
        ];
    }

    /**
     * Run the diagnostic.
     */
    public function check(): DiagnosticResult
    {
        try {
            MediaUploadConstraints::images();
            MediaUploadConstraints::avatar();
            MediaUploadConstraints::documents();
            MediaUploadConstraints::mixed();
        } catch (Throwable $exception) {
            return $this->fail('invalid')->withDetails($exception->getMessage());
        }

        return $this->pass('valid');
    }
}
