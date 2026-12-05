<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Example;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A field upload — the page's server-destination upload and the quick edit modal's FilePond —
 * is authorized on the Admin Section the request names, like writing that section's record:
 * the section configures the model, the field is an upload the path serves, the record exists.
 */
class AdminFieldUploadAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.admin.list.section.examples.roles' => ['su', 'admin', 'user']]);

        Storage::fake('docs');
        Storage::fake('images');
    }

    #[Test]
    public function a_section_operator_uploads_the_page_field_of_an_existing_record(): void
    {
        $example = Example::factory()->create();
        $this->signInAs('user');

        $response = $this->upload('page', 'examples', $example->id)->assertOk()->assertJsonPath('status', 'OK');

        Storage::disk('docs')->assertExists('examples/'.$response->json('data.fullName'));
    }

    #[Test]
    #[DataProvider('paths')]
    public function an_upload_without_a_saved_record_is_authorized_on_the_section(string $path): void
    {
        $this->signInAs('user');

        $this->upload($path, $this->sectionOf($path))->assertOk()->assertJsonPath('status', 'OK');

        $this->assertCount(1, $this->storedFiles());
    }

    #[Test]
    #[DataProvider('paths')]
    public function a_role_without_the_section_is_refused_without_storing_a_file(string $path): void
    {
        config(['eraCms.admin.list.section.'.$this->sectionOf($path).'.roles' => ['su']]);
        $this->signInAs('admin');

        $this->upload($path, $this->sectionOf($path))->assertForbidden();

        $this->assertSame([], $this->storedFiles());
    }

    #[Test]
    public function the_named_section_decides_the_roles_when_sections_share_a_model(): void
    {
        config(['eraCms.admin.list.section.custom_resources.roles' => ['su']]);
        $example = Example::factory()->create();
        $this->signInAs('user');

        $this->upload('page', 'custom_resources', $example->id)->assertForbidden();

        $this->assertSame([], $this->storedFiles());
    }

    #[Test]
    #[DataProvider('incoherentSections')]
    public function a_section_that_does_not_configure_the_model_is_not_found(string $path, ?string $section): void
    {
        $this->signInAs('su');

        $this->upload($path, $section)->assertNotFound();

        $this->assertSame([], $this->storedFiles());
    }

    #[Test]
    #[DataProvider('paths')]
    public function a_missing_record_is_not_found(string $path): void
    {
        $this->signInAs('su');

        $this->upload($path, $this->sectionOf($path), 999)->assertNotFound();

        $this->assertSame([], $this->storedFiles());
    }

    #[Test]
    #[DataProvider('foreignFields')]
    public function a_path_refuses_a_field_it_does_not_serve(string $path, string $model, string $section, string $field): void
    {
        $this->signInAs('su');

        $this->upload($path, $section, null, $model, $field)
            ->assertUnprocessable()
            ->assertJsonPath('status', 'KO');

        $this->assertSame([], $this->storedFiles());
    }

    #[Test]
    #[DataProvider('paths')]
    public function an_unauthenticated_upload_returns_401_json(string $path): void
    {
        $this->upload($path, $this->sectionOf($path))->assertUnauthorized()->assertJsonStructure(['message']);

        $this->assertSame([], $this->storedFiles());
    }

    public static function paths(): array
    {
        return ['page' => ['page'], 'modal' => ['modal']];
    }

    public static function incoherentSections(): array
    {
        return [
            'page without section' => ['page', null],
            'page with another model section' => ['page', 'news'],
            'page with unknown section' => ['page', 'missing'],
            'modal without section' => ['modal', null],
            'modal with another model section' => ['modal', 'examples'],
        ];
    }

    /**
     * The page serves server-destination uploads, the modal FilePond fields: neither reaches
     * the other's fields, nor a field that uploads nothing.
     */
    public static function foreignFields(): array
    {
        return [
            'page with a modal field' => ['page', 'HpSlider', 'hpsliders', 'image'],
            'page with a form-destination field' => ['page', 'Example', 'examples', 'image'],
            'page with a text field' => ['page', 'Example', 'examples', 'title'],
            'modal with a page field' => ['modal', 'Example', 'examples', 'doc'],
            'modal with a text field' => ['modal', 'HpSlider', 'hpsliders', 'title'],
        ];
    }

    private function sectionOf(string $path): string
    {
        return $path === 'page' ? 'examples' : 'hpsliders';
    }

    private function upload(string $path, ?string $section, ?int $id = null, ?string $model = null, ?string $field = null): TestResponse
    {
        $query = $section === null ? '' : '?section='.$section;
        $record = $id === null ? '' : '/'.$id;
        $base = '/'.config('eraCms.admin.option.path').'/api/';
        $headers = ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest'];

        if ($path === 'page') {
            $model ??= 'Example';

            $field ??= 'doc';

            return $this->post($base."uploadifiveSingle/{$model}{$record}{$query}", ['key' => $field, 'Filedata' => $this->fileFor($field)], $headers);
        }

        $model ??= 'HpSlider';
        $field ??= 'image';

        return $this->post($base."filePond/{$model}/{$field}{$record}{$query}", ['filePond' => $this->fileFor($field)], $headers);
    }

    /** A file the field itself accepts, so a refusal comes from the path and not from validation. */
    private function fileFor(string $field): UploadedFile
    {
        return $field === 'doc'
            ? UploadedFile::fake()->create('brochure.pdf', 10, 'application/pdf')
            : UploadedFile::fake()->image('photo.png', 10, 10);
    }

    /**
     * @return list<string>
     */
    private function storedFiles(): array
    {
        return [...Storage::disk('docs')->allFiles(), ...Storage::disk('images')->allFiles()];
    }

    private function signInAs(string $role): void
    {
        $user = AdminUser::factory()->create(['locale' => 'en']);
        $user->roles()->attach(Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 1]));
        $this->actingAs($user, 'admin');
    }
}
