<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Media;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Media Library API permissions follow its Admin Section, and never grant access to Attached Media:
 * the section roles manage the library, `select_roles` only read its grid to pick a media.
 */
class AdminMediaLibraryAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[DataProvider('refusedLibraryRequests')]
    public function a_role_outside_the_library_returns_403_without_changing_media(string $role, string $operation): void
    {
        $media = $this->libraryMedia();
        $attributes = $media->fresh()->getAttributes();
        $this->signInAs($role);

        $this->libraryRequest($operation, $media->id)->assertForbidden()->assertJsonStructure(['message']);

        $this->assertSame($attributes, $media->fresh()->getAttributes());
        $this->assertDatabaseCount('media', 1);
        $this->assertSame(['docs/library.pdf'], Storage::disk('media')->allFiles());
        $this->assertSame('Original', $media->fresh()->title);
    }

    #[Test]
    #[DataProvider('libraryRequests')]
    public function an_unauthenticated_library_request_returns_401_json(string $operation): void
    {
        $media = $this->libraryMedia();

        $this->libraryRequest($operation, $media->id)
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);

        $this->assertModelExists($media);
        $this->assertDatabaseCount('media', 1);
        $this->assertSame(['docs/library.pdf'], Storage::disk('media')->allFiles());
        $this->assertSame('Original', $media->fresh()->title);
    }

    #[Test]
    public function the_super_user_reads_edits_and_deletes_a_library_media(): void
    {
        $media = $this->libraryMedia();
        $this->signInAs('su');

        $this->libraryRequest('grid', $media->id)->assertOk()->assertJsonPath('data.0.id', $media->id);
        $this->libraryRequest('edit', $media->id)->assertOk()->assertSee('filemanager-edit-form');
        $this->libraryRequest('update', $media->id)->assertOk()->assertJsonPath('status', 'OK');
        $this->assertSame('Changed', $media->fresh()->title);
        $this->libraryRequest('delete', $media->id)->assertOk()->assertJsonPath('status', 'OK');

        $this->assertModelMissing($media);
        Storage::disk('media')->assertMissing('docs/library.pdf');
    }

    #[Test]
    public function the_super_user_uploads_a_library_media(): void
    {
        Storage::fake('media');
        $this->signInAs('su');

        $this->libraryRequest('upload', 0)->assertOk()->assertJsonPath('status', 'OK');

        Storage::disk('media')->assertExists('images/photo.png');
        $this->assertDatabaseHas('media', ['file_name' => 'photo.png', 'model_type' => null, 'model_id' => null]);
    }

    #[Test]
    public function the_library_opens_without_an_initial_selection_and_hides_attached_media(): void
    {
        $media = $this->libraryMedia();
        $attached = Media::factory()->create(['collection_name' => 'docs']);
        $this->signInAs('su');

        $this->getJson('/'.config('eraCms.admin.option.path').'/api/file-manager/grid')
            ->assertOk()->assertJsonPath('data.0.id', $media->id)->assertJsonCount(1, 'data')
            ->assertJsonMissing(['id' => $attached->id]);
    }

    #[Test]
    public function a_json_request_without_an_ajax_header_returns_401(): void
    {
        $this->getJson('/'.config('eraCms.admin.option.path').'/api/file-manager/grid')
            ->assertUnauthorized()->assertJsonStructure(['message']);
    }

    #[Test]
    public function a_selecting_role_reads_the_library_grid(): void
    {
        $media = $this->libraryMedia();
        $this->signInAs('user');

        $this->libraryRequest('grid', $media->id)->assertOk()->assertJsonPath('data.0.id', $media->id);
    }

    #[Test]
    public function the_selecting_roles_are_read_from_the_section_configuration(): void
    {
        $media = $this->libraryMedia();
        $this->signInAs('user');
        config(['eraCms.admin.list.section.media.select_roles' => ['su', 'admin']]);

        $this->libraryRequest('grid', $media->id)->assertForbidden();

        config(['eraCms.admin.list.section.media.select_roles' => null, 'eraCms.admin.list.section.media.roles' => ['user']]);

        $this->libraryRequest('grid', $media->id)->assertOk();
    }

    #[Test]
    public function the_library_permissions_are_read_from_the_section_configuration(): void
    {
        $media = $this->libraryMedia();
        $this->signInAs('admin');

        $this->libraryRequest('edit', $media->id)->assertOk();

        config(['eraCms.admin.list.section.media.roles' => ['su']]);

        $this->libraryRequest('edit', $media->id)->assertForbidden();
    }

    #[Test]
    #[DataProvider('recordRequests')]
    public function an_attached_media_returns_404_and_remains_unchanged(string $operation): void
    {
        Storage::fake('media');
        $media = Media::factory()->create(['title' => 'Original', 'collection_name' => 'docs', 'disk' => 'media']);
        $attributes = $media->fresh()->getAttributes();
        $this->signInAs('su');

        $this->libraryRequest($operation, $media->id)->assertNotFound()->assertJsonStructure(['error_code']);

        $this->assertSame($attributes, $media->fresh()->getAttributes());
        $this->assertSame('Original', $media->fresh()->title);
    }

    #[Test]
    #[DataProvider('recordRequests')]
    public function an_unknown_library_media_returns_404(string $operation): void
    {
        Storage::fake('media');
        $this->signInAs('su');

        $this->libraryRequest($operation, 999)->assertNotFound()->assertJsonStructure(['error_code']);

        $this->assertDatabaseEmpty('media');
        $this->assertEmpty(Storage::disk('media')->allFiles());
    }

    #[Test]
    public function an_ordinary_admin_page_still_redirects_guests_to_login(): void
    {
        $this->get('/'.config('eraCms.admin.option.path').'/list/media')
            ->assertRedirect(route('admin_login'));
    }

    /** @return array<string, array{string}> */
    public static function libraryRequests(): array
    {
        return ['grid' => ['grid'], 'edit' => ['edit'], 'update' => ['update'], 'delete' => ['delete'], 'upload' => ['upload']];
    }

    /** @return array<string, array{string, string}> */
    public static function refusedLibraryRequests(): array
    {
        $requests = [];
        foreach (['user'] as $role) {
            foreach (['edit', 'update', 'delete', 'upload'] as $operation) {
                $requests[$role.' '.$operation] = [$role, $operation];
            }
        }

        return $requests;
    }

    /** @return array<string, array{string}> */
    public static function recordRequests(): array
    {
        return ['edit' => ['edit'], 'update' => ['update'], 'delete' => ['delete']];
    }

    private function libraryMedia(): Media
    {
        Storage::fake('media');
        Storage::disk('media')->put('docs/library.pdf', 'test');

        return Media::factory()->library()->create(['title' => 'Original', 'collection_name' => 'docs', 'file_name' => 'library.pdf', 'disk' => 'media']);
    }

    private function signInAs(string $role): void
    {
        $user = AdminUser::factory()->create(['locale' => 'en']);
        $user->roles()->attach(Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 1]));
        $this->actingAs($user, 'admin');
    }

    private function libraryRequest(string $operation, int $mediaId): TestResponse
    {
        [$method, $path, $data] = match ($operation) {
            'grid' => ['GET', 'file-manager/grid/'.$mediaId, []],
            'edit' => ['GET', 'file-manager/edit/'.$mediaId, []],
            'update' => ['POST', 'file-manager/edit/'.$mediaId, ['title' => 'Changed', 'lang' => null, 'sort' => 10, 'media_category_id' => null, 'is_active' => 1]],
            'delete' => ['DELETE', 'file-manager/delete/'.$mediaId, []],
            'upload' => ['POST', 'filemanager/upload', ['Filedata' => UploadedFile::fake()->image('photo.png', 10, 10)]],
        };

        return $this->json($method, '/'.config('eraCms.admin.option.path').'/api/'.$path, $data, ['X-Requested-With' => 'XMLHttpRequest']);
    }
}
