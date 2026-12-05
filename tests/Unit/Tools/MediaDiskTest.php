<?php

namespace Tests\Unit\Tools;

use App\eraCms\Admin\Dictionary\MediaDiskType;
use App\eraCms\Admin\Dictionary\MediaType;
use App\eraCms\Tools\ValueObject\MediaDisk;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaDiskTest extends TestCase
{
    /**
     * @return array<string, array{MediaType, MediaDiskType}>
     */
    public static function mediaTypes(): array
    {
        return [
            'image' => [MediaType::Image, MediaDiskType::Image],
            'document' => [MediaType::Doc, MediaDiskType::Doc],
            'video' => [MediaType::Video, MediaDiskType::Video],
        ];
    }

    #[Test]
    #[DataProvider('mediaTypes')]
    public function it_resolves_the_disk_of_a_media_type_from_the_enum_and_from_its_string(MediaType $mediaType, MediaDiskType $disk): void
    {
        $this->assertSame($disk, MediaDisk::getFromMediaType($mediaType));
        $this->assertSame($disk, MediaDisk::fromString($mediaType->value));
    }

    #[Test]
    public function it_rejects_an_unknown_media_type_string(): void
    {
        $this->expectException(Exception::class);

        MediaDisk::fromString('exe');
    }

    /**
     * @return array<string, array{MediaType, string}>
     */
    public static function repositories(): array
    {
        return [
            'image' => [MediaType::Image, 'media/images/company'],
            'document' => [MediaType::Doc, 'media/docs/company'],
            'video' => [MediaType::Video, 'media/video/company'],
        ];
    }

    #[Test]
    #[DataProvider('repositories')]
    public function it_derives_the_repository_from_the_media_type_and_the_folder(MediaType $mediaType, string $repository): void
    {
        $this->assertSame(
            $repository,
            MediaDisk::getRepositoryFromProperty(['mediaType' => $mediaType->value, 'folder' => 'company'])
        );
    }
}
