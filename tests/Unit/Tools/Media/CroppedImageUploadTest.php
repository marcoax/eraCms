<?php

namespace Tests\Unit\Tools\Media;

use App\eraCms\Tools\Media\CroppedImageUpload;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CroppedImageUploadTest extends TestCase
{
    #[Test]
    public function it_rejects_data_uri_content_that_is_not_an_image(): void
    {
        Storage::fake('media');

        try {
            (new CroppedImageUpload)->store(
                'data:image/png;base64,'.base64_encode('not an image'),
                'payload.png',
                collect(),
                'media',
                'images',
            );

            $this->fail('Non-image data URI content was accepted.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Invalid image content.', $exception->getMessage());
        }

        Storage::disk('media')->assertDirectoryEmpty('images');
    }

    #[Test]
    public function it_rejects_a_data_uri_type_that_does_not_match_the_image_content(): void
    {
        Storage::fake('media');

        try {
            (new CroppedImageUpload)->store(
                'data:image/jpeg;base64,'.base64_encode($this->png()),
                'payload.jpg',
                collect(),
                'media',
                'images',
            );

            $this->fail('A mismatched data URI image type was accepted.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Data URI image type does not match its content.', $exception->getMessage());
        }

        Storage::disk('media')->assertDirectoryEmpty('images');
    }

    #[Test]
    public function it_accepts_webp_when_the_image_policy_allows_it(): void
    {
        Storage::fake('media');
        config()->set('eraCms.media.image.extensions', ['webp']);

        $fileDetails = (new CroppedImageUpload)->store(
            'data:image/webp;base64,'.base64_encode($this->webp()),
            'payload.webp',
            collect(),
            'media',
            'images',
        );

        $this->assertSame('webp', $fileDetails['extension']);
        Storage::disk('media')->assertExists('images/payload.webp');
    }

    #[Test]
    public function it_rejects_images_larger_than_the_policy_dimensions(): void
    {
        Storage::fake('media');
        config()->set('eraCms.media.image.max_dimension', 1);

        try {
            (new CroppedImageUpload)->store(
                'data:image/png;base64,'.base64_encode($this->png()),
                'payload.png',
                collect(),
                'media',
                'images',
            );

            $this->fail('An oversized cropper image was accepted.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Image dimensions exceed the configured limit.', $exception->getMessage());
        }

        Storage::disk('media')->assertDirectoryEmpty('images');
    }

    #[Test]
    public function it_rejects_images_larger_than_the_policy_file_size(): void
    {
        Storage::fake('media');
        config()->set('eraCms.media.image.max_kilobytes', 1);
        $oversizedPng = $this->png().str_repeat('a', 2048);

        try {
            (new CroppedImageUpload)->store(
                'data:image/png;base64,'.base64_encode($oversizedPng),
                'payload.png',
                collect(),
                'media',
                'images',
            );

            $this->fail('A cropper image over the file-size limit was accepted.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Image size exceeds the configured limit.', $exception->getMessage());
        }

        Storage::disk('media')->assertDirectoryEmpty('images');
    }

    #[Test]
    public function it_never_overwrites_a_file_when_the_prefixed_name_is_also_taken(): void
    {
        Storage::fake('media');
        mt_srand(1062);
        $firstPrefixedName = Str::slug(rand(10000, 99999).'_photo').'.png';
        Storage::disk('media')->put('images/photo.png', 'original');
        Storage::disk('media')->put('images/'.$firstPrefixedName, 'first prefixed');
        mt_srand(1062);

        try {
            $stored = new CroppedImageUpload()->store(
                'data:image/png;base64,'.base64_encode($this->png()),
                'photo.png',
                collect(),
                'media',
                'images',
            );
        } finally {
            mt_srand();
        }

        $this->assertNotContains($stored['fullName'], ['photo.png', $firstPrefixedName]);
        Storage::disk('media')->assertExists('images/'.$stored['fullName']);
        $this->assertSame('original', Storage::disk('media')->get('images/photo.png'));
        $this->assertSame('first prefixed', Storage::disk('media')->get('images/'.$firstPrefixedName));
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(2, 2);

        ob_start();
        imagepng($image);
        $contents = ob_get_clean();
        imagedestroy($image);

        return $contents;
    }

    private function webp(): string
    {
        $image = imagecreatetruecolor(2, 2);

        ob_start();
        imagewebp($image);
        $contents = ob_get_clean();
        imagedestroy($image);

        return $contents;
    }
}
