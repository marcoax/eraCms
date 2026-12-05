<?php

namespace Tests\Feature\Doctor;

use App\Doctor\Diagnostics\MediaUploadConfigurationIsValid;
use Laravel\Doctor\Facades\Doctor;
use Laravel\Doctor\Results\Status;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaUploadConfigurationIsValidTest extends TestCase
{
    #[Test]
    public function it_passes_when_all_media_upload_policies_are_valid(): void
    {
        $result = (new MediaUploadConfigurationIsValid)->check();

        $this->assertSame(Status::Pass, $result->status);
        $this->assertSame('media-upload-configuration-is-valid.valid', $result->code);
    }

    #[Test]
    public function it_fails_when_a_media_upload_policy_is_invalid(): void
    {
        config()->set('eraCms.media.avatar.max_kilobytes', 0);

        $result = (new MediaUploadConfigurationIsValid)->check();

        $this->assertSame(Status::Fail, $result->status);
        $this->assertSame('media-upload-configuration-is-valid.invalid', $result->code);
        $this->assertSame('Media max kilobytes must be a positive integer.', $result->details);
    }

    #[Test]
    public function it_is_registered_with_doctor(): void
    {
        $report = Doctor::only(MediaUploadConfigurationIsValid::class)->run();

        $this->assertCount(1, $report->diagnostics());
        $this->assertFalse($report->hasFailures());
    }
}
