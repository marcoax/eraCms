<?php

namespace Tests\Unit\Tools\Media;

use App\eraCms\Tools\Media\InvalidMediaDataException;
use App\eraCms\Tools\Media\MediaFileUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaFileUploadTest extends TestCase
{
    #[Test]
    public function it_stores_an_uploaded_file_with_its_content_detected_extension(): void
    {
        Storage::fake('media');
        $temporaryFile = tmpfile();
        $temporaryPath = stream_get_meta_data($temporaryFile)['uri'];
        $image = imagecreatetruecolor(10, 10);
        imagejpeg($image, $temporaryPath);
        $uploadedFile = new UploadedFile(
            $temporaryPath,
            'payload.php',
            'application/x-httpd-php',
            test: true,
        );

        $fileDetails = (new MediaFileUpload)->store($uploadedFile);

        $this->assertSame('jpg', $fileDetails['extension']);
        Storage::disk('media')->assertExists('images/payload.jpg');
        Storage::disk('media')->assertMissing('images/payload.php');
    }

    #[Test]
    public function it_rejects_an_upload_that_did_not_complete(): void
    {
        Storage::fake('media');
        $uploadedFile = new UploadedFile(
            stream_get_meta_data(tmpfile())['uri'],
            'payload.jpg',
            'image/jpeg',
            UPLOAD_ERR_PARTIAL,
            test: false,
        );

        $this->expectException(InvalidMediaDataException::class);

        (new MediaFileUpload)->store($uploadedFile);
    }

    #[Test]
    public function it_never_overwrites_a_file_when_the_prefixed_name_is_also_taken(): void
    {
        Storage::fake('media');
        mt_srand(1062);
        $firstPrefixedName = Str::slug(rand(10000, 99999).'_photo').'.jpg';
        Storage::disk('media')->put('images/photo.jpg', 'original');
        Storage::disk('media')->put('images/'.$firstPrefixedName, 'first prefixed');
        mt_srand(1062);

        try {
            $stored = new MediaFileUpload()->store(UploadedFile::fake()->image('photo.jpg'));
        } finally {
            mt_srand();
        }

        $this->assertNotContains($stored['fullName'], ['photo.jpg', $firstPrefixedName]);
        Storage::disk('media')->assertExists('images/'.$stored['fullName']);
        $this->assertSame('original', Storage::disk('media')->get('images/photo.jpg'));
        $this->assertSame('first prefixed', Storage::disk('media')->get('images/'.$firstPrefixedName));
    }
}
