<?php

namespace Tests\Unit;

use App\eraCms\Admin\Helpers\AdminModalDataMapper;
use App\Models\Discount;
use App\Models\Domain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminCrudModalConfigTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function configuration_data_mapper()
    {
        $discount = Discount::factory()->create();
        Domain::factory(3)->create(['domain' => 'discount']);
        $result = (new AdminModalDataMapper($discount))->mapper();
        $this->assertArrayHasKey('id', $result);
    }

    #[Test]
    public function configuration_data_mapper_has_translatable_key()
    {
        $discount = Discount::factory()->create();
        Domain::factory(3)->create(['domain' => 'discount']);
        $result = (new AdminModalDataMapper($discount))->mapper();
        $this->assertArrayHasKey('translatable', $result['code']);
    }

    #[Test]
    public function configuration_data_mapper_has_relation_options()
    {
        $discount = Discount::factory()->create();
        Domain::factory(3)->create(['domain' => 'discount']);
        $result = (new AdminModalDataMapper($discount))->mapper();
        $this->assertArrayHasKey('options', $result['type']);
        $this->assertCount(3, $result['type']['options']);
    }

    #[Test]
    #[DataProvider('uploadRepositories')]
    public function file_upload_media_url_remains_a_base_directory_for_original_filename_composition(string $mediaType, string $repository, string $folder, bool $folderExists, string $expectedUrl): void
    {
        Storage::fake('media');
        if ($folderExists) {
            Storage::disk('media')->makeDirectory($repository.'/'.$folder);
        }
        $this->app->usePublicPath(Storage::disk('media')->path(''));
        config([
            'app.url' => 'https://cms.example',
            'eraCms.admin.path.assets' => '',
            'eraCms.admin.path.img_repository' => 'images/',
            'eraCms.admin.path.doc_repository' => 'docs/',
        ]);
        $model = new class($mediaType, $folder)
        {
            public function __construct(private string $mediaType, private string $folder) {}

            public function getFieldSpec(): array
            {
                return ['image' => ['type' => 'fileupload', 'mediaType' => $this->mediaType, 'folder' => $this->folder]];
            }
        };

        $fields = new AdminModalDataMapper($model)->mapper();

        $this->assertSame($expectedUrl, $fields['image']['media_url']);
    }

    public static function uploadRepositories(): array
    {
        return [
            'existing image folder' => ['Img', 'images', 'products', true, 'https://cms.example/images/products'],
            'image folder before first upload' => ['Img', 'images', 'products', false, 'https://cms.example/images/products'],
            'image repository root' => ['Img', 'images', '', false, 'https://cms.example/images'],
            'document folder' => ['Doc', 'docs', 'products', true, 'https://cms.example/docs/products'],
            'document folder before first upload' => ['Doc', 'docs', 'products', false, 'https://cms.example/docs/products'],
        ];
    }
}
