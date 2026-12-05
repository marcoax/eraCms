<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use App\Models\Social;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * `Social::icon` reaches the public footer and navbar through `<x-ui.icon>`,
 * which escapes it; the admin form still rejects anything that is not an
 * icon name, so a malformed value never renders a broken icon.
 */
class SocialIconValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->getAdminOptionSetUp();
        $admin = AdminUser::factory()->create(['locale' => 'it']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($admin, 'admin');
    }

    #[Test]
    #[DataProvider('hostileIcons')]
    public function the_blade_form_rejects_a_malformed_icon(string $icon): void
    {
        $this->post(route('admin_store', ['section' => 'socials']), $this->payload(['icon' => $icon]))
            ->assertSessionHasErrors('icon');

        $this->assertDatabaseCount('socials', 0);
    }

    #[Test]
    #[DataProvider('hostileIcons')]
    public function the_modal_rejects_a_malformed_icon(string $icon): void
    {
        $this->postJson(route('admin.crud.create', ['section' => 'socials', 'model' => 'Social']), $this->payload(['icon' => $icon]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('icon');
    }

    #[Test]
    #[DataProvider('validIcons')]
    public function the_blade_form_accepts_a_legitimate_icon(string $icon): void
    {
        $this->post(route('admin_store', ['section' => 'socials']), $this->payload(['icon' => $icon]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('socials', ['icon' => $icon]);
    }

    #[Test]
    public function the_inline_list_edit_rejects_a_malformed_icon(): void
    {
        $social = Social::factory()->create(['icon' => 'facebook']);

        $this->patchJson(route('admin.api.list_field', ['section' => 'socials', 'id' => $social->id]), [
            'field' => 'icon',
            'value' => 'x" onmouseover="alert(1)',
        ])->assertUnprocessable();

        $this->assertSame('facebook', $social->fresh()->icon);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function hostileIcons(): array
    {
        return [
            'closes the attribute' => ['x" onmouseover="alert(1)'],
            'closes the tag' => ['x"></i><script>alert(1)</script>'],
            'single quote' => ["x' onclick='alert(1)"],
            'angle brackets' => ['<script>'],
            'full font awesome class' => ['fa-solid fa-user'],
            'tailwind utilities' => ['text-2xl text-white'],
            'leading separator' => [',user'],
            'three stacked names' => ['circle,user,plus'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validIcons(): array
    {
        return [
            'plain name' => ['facebook'],
            'hyphenated name' => ['share-alt'],
            'underscored name' => ['arrow_back'],
            'digits' => ['x-twitter2'],
            'stacked pair' => ['circle,user'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Facebook',
            'icon' => 'facebook',
            'link' => 'https://example.test/facebook',
            'sort' => 1,
        ], $overrides);
    }
}
