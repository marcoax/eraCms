<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Example;
use App\Models\Project;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A Doc field uploads to the server: its own endpoint validates and stores the
 * file, and the form carries only the stored name. A file posted on that field
 * with the form, the modal or the inline editor is refused and never stored,
 * so it cannot bypass the document policy.
 */
class AdminUploadDestinationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.admin.list.section.examples.roles' => ['su', 'admin']]);

        Storage::fake('docs');
        $admin = AdminUser::factory()->create(['locale' => 'en']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($admin, 'admin');
    }

    #[Test]
    public function the_edit_form_refuses_a_file_posted_on_a_server_destination_field(): void
    {
        $example = Example::factory()->create(['doc' => 'brochure.pdf']);

        $this->post(route('admin_update', ['section' => 'examples', 'id' => $example->id]), [
            ...$this->examplePayload($example),
            'doc' => UploadedFile::fake()->create('evil.html', 5000, 'text/html'),
        ])->assertSessionHasErrors('doc');

        $this->assertSame('brochure.pdf', $example->fresh()->doc);
        $this->assertSame([], Storage::disk('docs')->allFiles());
    }

    #[Test]
    public function the_edit_form_saves_the_name_of_a_server_destination_upload(): void
    {
        $example = Example::factory()->create(['doc' => 'brochure.pdf']);

        $this->post(route('admin_update', ['section' => 'examples', 'id' => $example->id]), [
            ...$this->examplePayload($example),
            'doc' => 'price-list.pdf',
        ])->assertSessionHasNoErrors();

        $this->assertSame('price-list.pdf', $example->fresh()->doc);
    }

    #[Test]
    public function the_modal_refuses_a_file_posted_on_a_server_destination_field(): void
    {
        $project = Project::factory()->create(['doc' => 'brochure.pdf']);

        $this->post(url(admin_resolve_path()."/api/update/Project/{$project->id}").'?section=projects', [
            'doc' => UploadedFile::fake()->create('evil.html', 5000, 'text/html'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('doc');

        $this->assertSame('brochure.pdf', $project->fresh()->doc);
        $this->assertSame([], Storage::disk('docs')->allFiles());
    }

    #[Test]
    public function the_inline_editor_refuses_a_file_on_a_server_destination_field(): void
    {
        $example = Example::factory()->create(['doc' => 'brochure.pdf']);

        $this->patch(route('admin.api.list_field', ['section' => 'examples', 'id' => $example->id]), [
            'field' => 'doc',
            'value' => UploadedFile::fake()->create('evil.html', 5000, 'text/html'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('value');

        $this->assertSame('brochure.pdf', $example->fresh()->doc);
    }

    /**
     * @return array<string, mixed>
     */
    private function examplePayload(Example $example): array
    {
        return [
            'title' => $example->title,
            'title_it' => 'Esempio',
            'article_2_id' => Article::factory()->create()->id,
            'sort' => 1,
            'date_start' => '04-03-2026',
            'date_end' => '05-03-2026',
        ];
    }
}
