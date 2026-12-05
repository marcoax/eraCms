<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Example;
use App\Models\Media;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The Media tab's upload, cropper, gallery refresh and order save act on the host record's
 * Attached Media, so they are authorized like writing that record: the section in the path
 * names it, its roles decide, the record must exist, and every media sorted must be the
 * record's own, in the gallery being sorted.
 */
class AdminAttachedMediaWriteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Example $example;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.admin.list.section.examples.roles' => ['su', 'admin', 'user']]);

        Storage::fake('media');
        $this->example = Example::factory()->create();
    }

    #[Test]
    public function a_section_operator_uploads_crops_refreshes_and_sorts_the_record_media(): void
    {
        $this->signInAs('user');

        $this->send('upload', 'examples', $this->example->id)->assertOk()->assertJsonPath('data', 'images');
        $this->send('crop', 'examples', $this->example->id)->assertOk()->assertJsonPath('data', 'images');
        [$uploaded, $cropped] = $this->example->media()->orderBy('id')->get();

        $this->send('refresh', 'examples', $this->example->id)
            ->assertOk()
            ->assertSee('box_media_'.$uploaded->id)
            ->assertSee('box_media_'.$cropped->id);

        $this->sort('examples', 'images', [$cropped->id, $uploaded->id])->assertOk();

        $this->assertSame(10, $cropped->fresh()->sort);
        $this->assertSame(20, $uploaded->fresh()->sort);
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function a_role_without_the_section_is_refused_and_changes_nothing(string $endpoint): void
    {
        config(['eraCms.admin.list.section.examples.roles' => ['su']]);
        $media = $this->imagesOf($this->example, 2, ['sort' => 50]);
        $this->signInAs('admin');

        $this->send($endpoint, 'examples', $this->example->id, $media)->assertForbidden();

        $this->assertUnchanged($media);
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function the_named_section_decides_the_roles_when_sections_share_a_model(string $endpoint): void
    {
        config(['eraCms.admin.list.section.custom_resources.roles' => ['su']]);
        $media = $this->imagesOf($this->example, 2, ['sort' => 50]);
        $this->signInAs('user');

        $this->send($endpoint, 'custom_resources', $this->example->id, $media)->assertForbidden();

        $this->assertUnchanged($media);
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function a_missing_record_or_unknown_section_is_not_found(string $endpoint): void
    {
        $media = $this->imagesOf($this->example, 2, ['sort' => 50]);
        $this->signInAs('su');

        $this->send($endpoint, 'examples', $this->example->id + 999, $media)->assertNotFound();
        $this->send($endpoint, 'missing', $this->example->id, $media)->assertNotFound();

        $this->assertUnchanged($media);
    }

    #[Test]
    #[DataProvider('endpoints')]
    public function an_unauthenticated_request_returns_401_json(string $endpoint): void
    {
        $media = $this->imagesOf($this->example, 2, ['sort' => 50]);

        $this->send($endpoint, 'examples', $this->example->id, $media)->assertUnauthorized()->assertJsonStructure(['message']);

        $this->assertUnchanged($media);
    }

    #[Test]
    #[DataProvider('sharedModelSections')]
    public function the_cropper_applies_the_geometry_of_the_named_section(string $section, int $status): void
    {
        config(['eraCms.admin.list.section.custom_resources.mediaCropper' => null]);
        $this->signInAs('su');

        $this->send('crop', $section, $this->example->id)->assertStatus($status);

        $this->assertSame($status === 200 ? 1 : 0, $this->example->media()->count());
    }

    #[Test]
    #[DataProvider('documentSections')]
    public function the_upload_applies_the_file_kinds_of_the_named_section(string $section, int $status): void
    {
        $this->signInAs('su');
        $document = ['Filedata' => UploadedFile::fake()->create('terms.pdf', 4, 'application/pdf')];

        $this->post($this->url('uploadifiveMedia', $section, $this->example->id), $document, $this->headers())
            ->assertStatus($status);

        $this->assertSame($status === 200 ? 1 : 0, $this->example->media()->count());
    }

    #[Test]
    #[DataProvider('foreignMedia')]
    public function a_sort_with_a_media_outside_the_gallery_is_refused_before_any_change(string $foreign): void
    {
        $own = $this->imagesOf($this->example, 2, ['sort' => 50]);
        $intruder = match ($foreign) {
            'another record' => $this->imagesOf(Example::factory()->create(), 1, ['sort' => 50])->sole(),
            'another collection' => Media::factory()->create(['model_type' => Example::class, 'model_id' => $this->example->id, 'collection_name' => 'docs', 'sort' => 50]),
            'the Library' => Media::factory()->library()->create(['sort' => 50]),
            'no media' => null,
        };
        $this->signInAs('su');

        $this->sort('examples', 'images', [$own[1]->id, $intruder->id ?? 999999, $own[0]->id])->assertNotFound();

        $this->assertUnchanged($intruder === null ? $own : $own->push($intruder));
    }

    public static function endpoints(): array
    {
        return ['upload' => ['upload'], 'crop' => ['crop'], 'refresh' => ['refresh'], 'sort' => ['sort']];
    }

    /**
     * Two sections of the Example model; only examples configures a cropper here.
     */
    public static function sharedModelSections(): array
    {
        return ['examples' => ['examples', 200], 'custom resources' => ['custom_resources', 422]];
    }

    /**
     * Two sections of the Example model; examples shows only images, custom resources both kinds.
     */
    public static function documentSections(): array
    {
        return ['custom resources' => ['custom_resources', 200], 'examples' => ['examples', 422]];
    }

    public static function foreignMedia(): array
    {
        return [
            'another record' => ['another record'],
            'another collection' => ['another collection'],
            'the Library' => ['the Library'],
            'a missing media' => ['no media'],
        ];
    }

    /**
     * @param  iterable<Media>  $media  the record's images, sorted in reverse by the sort endpoint
     */
    private function send(string $endpoint, string $section, int $id, iterable $media = []): TestResponse
    {
        return match ($endpoint) {
            'upload' => $this->post($this->url('uploadifiveMedia', $section, $id), ['Filedata' => UploadedFile::fake()->image('photo.png', 10, 10)], $this->headers()),
            'crop' => $this->post($this->url('cropperMedia', $section, $id), ['image' => $this->dataUri(), 'filename' => 'photo.png'], $this->headers()),
            'refresh' => $this->get($this->url('updateHtml', $section, $id).'/images', $this->headers()),
            'sort' => $this->sort($section, 'images', collect($media)->reverse()->pluck('id')->all(), $id),
        };
    }

    /**
     * @param  list<int>  $mediaIds
     */
    private function sort(string $section, string $mediaType, array $mediaIds, ?int $id = null): TestResponse
    {
        return $this->post($this->url('updateMediaSortList', $section, $id ?? $this->example->id).'/'.$mediaType, ['media' => $mediaIds], $this->headers());
    }

    private function url(string $endpoint, string $section, int $id): string
    {
        return '/'.config('eraCms.admin.option.path')."/api/{$endpoint}/{$section}/{$id}";
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return Collection<int, Media>
     */
    private function imagesOf(Example $example, int $count, array $attributes): Collection
    {
        return Media::factory()->count($count)->create(['model_type' => Example::class, 'model_id' => $example->id, 'collection_name' => 'images', ...$attributes])->toBase();
    }

    /**
     * No media added, none re-sorted, no file stored.
     *
     * @param  iterable<Media>  $media
     */
    private function assertUnchanged(iterable $media): void
    {
        $media = collect($media);
        $this->assertSame($media->count(), Media::query()->count());
        $media->each(fn (Media $item) => $this->assertSame(50, $item->fresh()->sort));
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    private function dataUri(): string
    {
        $image = imagecreatetruecolor(10, 10);
        ob_start();
        imagepng($image);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($binary);
    }

    private function signInAs(string $role): void
    {
        $user = AdminUser::factory()->create(['locale' => 'en']);
        $user->roles()->attach(Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 1]));
        $this->actingAs($user, 'admin');
    }
}
