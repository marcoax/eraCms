<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Example;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A File Manager field opens the Media Library to the `select_roles` of the `media` section,
 * and the library offers upload, metadata edit and delete only to the section roles.
 */
class AdminFileManagerFieldAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.admin.list.section.examples.roles' => ['su', 'admin', 'user']]);
    }

    /**
     * @param  array<string, array<int, string>|null>  $media  overrides of the shipped `media` section
     */
    #[Test]
    #[DataProvider('operators')]
    public function the_library_follows_the_media_section_roles(string $role, array $media, bool $selects, bool $manages): void
    {
        foreach ($media as $key => $roles) {
            config()->set('eraCms.admin.list.section.media.'.$key, $roles);
        }
        $example = Example::factory()->create();

        $form = $this->actingAs($this->adminWithRole($role), 'admin')
            ->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]))
            ->assertOk()
            ->getContent();

        $this->assertSame($selects, str_contains($form, 'data-input="image_media_id"'));
        $this->assertStringContainsString(':can-manage="'.json_encode($manages).'"', $form);
    }

    /**
     * @return array<string, array{string, array<string, array<int, string>|null>, bool, bool}>
     */
    public static function operators(): array
    {
        return [
            'su' => ['su', [], true, true],
            'admin' => ['admin', [], true, true],
            'user selects only' => ['user', [], true, false],
            'user outside select_roles' => ['user', ['select_roles' => ['su', 'admin']], false, false],
            'select_roles defaults to the section roles' => ['user', ['select_roles' => null], false, false],
            'admin when media is su only' => ['admin', ['roles' => ['su']], true, false],
            'su whatever media allows' => ['su', ['roles' => ['admin'], 'select_roles' => ['admin']], true, true],
        ];
    }

    private function adminWithRole(string $role): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(
            Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 10])
        );

        return $adminUser;
    }
}
