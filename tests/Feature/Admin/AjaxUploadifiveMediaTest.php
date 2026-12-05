<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Example;
use App\Models\Product;
use App\Models\Role;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The Media tab posts to /api/uploadifiveMedia/{section}/{id} without a field spec key:
 * the upload form has no data-key, so the request carries generic media that answers
 * to no configured field. The section's upload constraints decide the accepted kinds
 * instead of rejecting the upload as an unknown field.
 */
class AjaxUploadifiveMediaTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    protected AdminUser $adminUser;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');
        Storage::fake('images', ['url' => '/media/images']);

        $this->adminUser = AdminUser::factory()->create();
        $this->adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->product = Product::factory()->create();
    }

    #[Test]
    public function it_stores_a_media_library_upload_posted_without_a_field_spec_key(): void
    {
        $this->postMedia(['Filedata' => UploadedFile::fake()->image('photo.png', 10, 10)])
            ->assertOk()
            ->assertJsonPath('status', 'OK');

        $media = $this->product->fresh()->media()->sole();
        $this->assertSame(Product::class, $media->model_type);
        $this->assertSame($this->product->id, $media->model_id);
        $this->assertSame('png', $media->file_ext);
        $this->assertSame('images', $media->collection_name);
        $this->assertSame('media', $media->disk);
        $this->assertGreaterThan(0, $media->size);
        Storage::disk('media')->assertExists('images/'.$media->file_name);
    }

    #[Test]
    public function it_rejects_a_file_type_the_mixed_policy_does_not_allow(): void
    {
        $this->postMedia(['Filedata' => UploadedFile::fake()->create('payload.exe', 4)])
            ->assertStatus(422)
            ->assertJsonPath('status', 'KO');

        $this->assertCount(0, $this->product->fresh()->media);
    }

    #[Test]
    public function it_stores_a_document_for_a_section_that_shows_documents(): void
    {
        $this->postMedia(['Filedata' => UploadedFile::fake()->create('terms.pdf', 4, 'application/pdf')])
            ->assertOk()
            ->assertJsonPath('data', 'docs');

        $this->assertSame('docs', $this->product->fresh()->media()->sole()->collection_name);
    }

    #[Test]
    public function it_rejects_a_document_for_a_section_that_shows_only_images(): void
    {
        $example = Example::factory()->create();

        $this->postMedia(['Filedata' => UploadedFile::fake()->create('terms.pdf', 4, 'application/pdf')], 'examples', $example->id)
            ->assertStatus(422)
            ->assertJsonPath('status', 'KO');

        $this->assertDatabaseEmpty('media');
    }

    #[Test]
    public function it_returns_a_validation_error_when_no_file_is_posted(): void
    {
        $this->postMedia([])
            ->assertStatus(422)
            ->assertJsonPath('status', 'KO');

        $this->assertCount(0, $this->product->fresh()->media);
    }

    #[Test]
    public function it_returns_not_found_when_the_record_does_not_exist(): void
    {
        $this->postMedia(['Filedata' => UploadedFile::fake()->image('photo.png', 10, 10)], 'products', $this->product->id + 999)
            ->assertNotFound();

        $this->assertDatabaseEmpty('media');
        $this->assertSame([], Storage::disk('media')->allFiles());
        $this->assertSame([], Storage::disk('images')->allFiles());
    }

    #[Test]
    public function it_returns_not_found_for_a_section_without_a_media_tab(): void
    {
        $tag = Tag::factory()->create();

        $this->postMedia(['Filedata' => UploadedFile::fake()->image('photo.png', 10, 10)], 'tags', $tag->id)
            ->assertNotFound();

        $this->assertDatabaseEmpty('media');
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postMedia(array $payload, string $section = 'products', ?int $id = null): TestResponse
    {
        $path = config('eraCms.admin.option.path');
        $id ??= $this->product->id;

        return $this->actingAs($this->adminUser, 'admin')
            ->post("/{$path}/api/uploadifiveMedia/{$section}/{$id}", $payload);
    }
}
