<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\Helpers\AdminModalDataMapper;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * An operator generates, lists and revokes their own API tokens from their profile;
 * a super user lists and revokes anyone's, but generates only their own.
 */
class AdminApiTokenTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_operator_with_a_token_role_generates_a_token_shown_once(): void
    {
        $operator = $this->adminWithRole('admin');

        $plainTextToken = $this->actingAs($operator, 'admin')
            ->postJson(route('admin.api.api_tokens.store', $operator), ['name' => 'Import script'])
            ->assertOk()
            ->json('data.token');

        $this->assertSame($operator->id, PersonalAccessToken::findToken($plainTextToken)?->tokenable_id);

        $list = $this->getJson(route('admin.api.api_tokens.index', $operator))->assertOk();
        $list->assertJsonCount(1, 'data.tokens')
            ->assertJsonPath('data.canCreate', true)
            ->assertJsonPath('data.tokens.0.name', 'Import script')
            ->assertJsonStructure(['data' => ['tokens' => [['id', 'name', 'created_at', 'last_used_at']]]]);
        $this->assertStringNotContainsString(explode('|', $plainTextToken)[1], $list->getContent());
        $this->assertArrayNotHasKey('token', $list->json('data.tokens.0'));
    }

    #[Test]
    public function the_same_name_may_be_given_to_several_tokens(): void
    {
        $operator = $this->adminWithRole('admin');
        $this->actingAs($operator, 'admin');

        $this->postJson(route('admin.api.api_tokens.store', $operator), ['name' => 'Script'])->assertOk();
        $this->postJson(route('admin.api.api_tokens.store', $operator), ['name' => 'Script'])->assertOk();

        $this->assertSame(2, $operator->tokens()->count());
    }

    #[Test]
    public function a_token_needs_a_name(): void
    {
        $operator = $this->adminWithRole('admin');

        $this->actingAs($operator, 'admin')
            ->postJson(route('admin.api.api_tokens.store', $operator), ['name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertSame(0, $operator->tokens()->count());
    }

    #[Test]
    public function an_operator_without_a_token_role_cannot_generate_a_token(): void
    {
        $operator = $this->adminWithRole('user');

        $this->actingAs($operator, 'admin')
            ->postJson(route('admin.api.api_tokens.store', $operator), ['name' => 'Script'])
            ->assertForbidden();

        $this->assertSame(0, $operator->tokens()->count());
    }

    #[Test]
    public function the_configured_token_roles_decide_who_generates_tokens(): void
    {
        config(['eraCms.api.routes.admin.token_roles' => ['user']]);
        $user = $this->adminWithRole('user');
        $admin = $this->adminWithRole('admin');

        $this->actingAs($user, 'admin')
            ->postJson(route('admin.api.api_tokens.store', $user), ['name' => 'Script'])
            ->assertOk();
        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.api.api_tokens.store', $admin), ['name' => 'Script'])
            ->assertForbidden();
    }

    #[Test]
    public function with_the_admin_api_switched_off_no_operator_generates_a_token_or_sees_the_field(): void
    {
        config(['eraCms.api.routes.admin.enabled' => false]);
        $admin = $this->adminWithRole('admin');
        $superUser = $this->adminWithRole('su');

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.api.api_tokens.store', $admin), ['name' => 'Script'])
            ->assertForbidden();
        $this->assertNull($this->tokenFieldOf($admin, $admin));
        $this->assertArrayNotHasKey('api_tokens', (new AdminModalDataMapper(new AdminUser))->mapper());

        $this->actingAs($superUser, 'admin')
            ->postJson(route('admin.api.api_tokens.store', $superUser), ['name' => 'Script'])
            ->assertForbidden();
        $this->getJson(route('admin.api.api_tokens.index', $admin))
            ->assertOk()
            ->assertJsonPath('data.canCreate', false);

        $this->assertSame(0, $admin->tokens()->count() + $superUser->tokens()->count());
    }

    #[Test]
    public function a_super_user_cannot_generate_a_token_for_another_operator(): void
    {
        $superUser = $this->adminWithRole('su');
        $other = $this->adminWithRole('admin');

        $this->actingAs($superUser, 'admin')
            ->postJson(route('admin.api.api_tokens.store', $other), ['name' => 'Script'])
            ->assertForbidden();

        $this->assertSame(0, $other->tokens()->count());
    }

    #[Test]
    public function a_super_user_impersonating_an_operator_cannot_generate_a_token_for_them(): void
    {
        $superUser = $this->adminWithRole('su');
        $target = $this->adminWithRole('admin');

        $this->actingAs($superUser, 'admin')->post(route('impersonate_admin', ['id' => $target->getKey()]));

        $this->postJson(route('admin.api.api_tokens.store', $target), ['name' => 'Script'])->assertForbidden();
        $this->getJson(route('admin.api.api_tokens.index', $target))->assertOk()->assertJsonPath('data.canCreate', false);
        $this->assertSame(0, $target->tokens()->count());
    }

    #[Test]
    public function an_operator_revokes_one_of_their_tokens(): void
    {
        $operator = $this->adminWithRole('admin');
        $revoked = $operator->createToken('Old')->accessToken;
        $kept = $operator->createToken('New')->accessToken;

        $this->actingAs($operator, 'admin')
            ->deleteJson(route('admin.api.api_tokens.destroy', [$operator, $revoked->id]))
            ->assertOk();

        $this->assertModelMissing($revoked);
        $this->assertModelExists($kept);
    }

    #[Test]
    public function an_operator_revokes_all_their_tokens(): void
    {
        $operator = $this->adminWithRole('admin');
        $operator->createToken('One');
        $operator->createToken('Two');
        $otherToken = $this->adminWithRole('admin')->createToken('Other')->accessToken;

        $this->actingAs($operator, 'admin')
            ->deleteJson(route('admin.api.api_tokens.destroy_all', $operator))
            ->assertOk();

        $this->assertSame(0, $operator->tokens()->count());
        $this->assertModelExists($otherToken);
    }

    #[Test]
    public function a_super_user_lists_and_revokes_another_operators_tokens(): void
    {
        $superUser = $this->adminWithRole('su');
        $other = $this->adminWithRole('admin');
        $first = $other->createToken('First')->accessToken;
        $other->createToken('Second');
        $this->actingAs($superUser, 'admin');

        $this->getJson(route('admin.api.api_tokens.index', $other))
            ->assertOk()
            ->assertJsonCount(2, 'data.tokens')
            ->assertJsonPath('data.canCreate', false);
        $this->deleteJson(route('admin.api.api_tokens.destroy', [$other, $first->id]))->assertOk();
        $this->assertModelMissing($first);
        $this->deleteJson(route('admin.api.api_tokens.destroy_all', $other))->assertOk();

        $this->assertSame(0, $other->tokens()->count());
    }

    #[Test]
    public function an_operator_who_is_not_a_super_user_cannot_reach_another_operators_tokens(): void
    {
        $operator = $this->adminWithRole('admin');
        $other = $this->adminWithRole('admin');
        $token = $other->createToken('Theirs')->accessToken;
        $this->actingAs($operator, 'admin');

        $this->getJson(route('admin.api.api_tokens.index', $other))->assertForbidden();
        $this->deleteJson(route('admin.api.api_tokens.destroy', [$other, $token->id]))->assertForbidden();
        $this->deleteJson(route('admin.api.api_tokens.destroy_all', $other))->assertForbidden();

        $this->assertModelExists($token);
    }

    #[Test]
    public function an_operator_without_a_token_role_cannot_list_their_own_tokens(): void
    {
        $operator = $this->adminWithRole('user');

        $this->actingAs($operator, 'admin')
            ->getJson(route('admin.api.api_tokens.index', $operator))
            ->assertForbidden();
    }

    #[Test]
    public function a_token_of_another_operator_is_not_found_through_the_wrong_owner(): void
    {
        $operator = $this->adminWithRole('admin');
        $otherToken = $this->adminWithRole('admin')->createToken('Theirs')->accessToken;

        $this->actingAs($operator, 'admin')
            ->deleteJson(route('admin.api.api_tokens.destroy', [$operator, $otherToken->id]))
            ->assertNotFound();

        $this->assertModelExists($otherToken);
    }

    #[Test]
    public function deleting_an_operator_from_the_section_deletes_their_tokens(): void
    {
        $superUser = $this->adminWithRole('su');
        $other = $this->adminWithRole('admin');
        $token = $other->createToken('Theirs')->accessToken;

        $this->actingAs($superUser, 'admin')
            ->deleteJson(route('admin.api.delete', ['adminusers', $other->id]))
            ->assertOk();

        $this->assertModelMissing($token);
    }

    #[Test]
    public function the_edit_form_offers_the_token_field_by_who_is_looking(): void
    {
        $admin = $this->adminWithRole('admin');
        $superUser = $this->adminWithRole('su');
        $user = $this->adminWithRole('user');

        $this->assertSame($admin->id, $this->tokenFieldOf($admin, $admin)['ownerId']);
        $this->assertNotNull($this->tokenFieldOf($superUser, $admin));
        $this->assertNull($this->tokenFieldOf($user, $user));
        $this->assertNull($this->tokenFieldOf($admin, $superUser));
    }

    #[Test]
    public function the_profile_modal_offers_the_token_field_to_operators_who_may_hold_tokens(): void
    {
        $admin = $this->adminWithRole('admin');

        $this->actingAs($admin, 'admin');

        // Built as resources/views/admin/master.blade.php builds the profile modal: from an unsaved model.
        $modalField = (new AdminModalDataMapper(new AdminUser))->mapper()['api_tokens']['componentData'] ?? null;
        $this->assertNotNull($modalField);
        $this->assertNull($modalField['ownerId']);
        $this->assertSame(
            route('admin.api.api_tokens.index', $admin),
            str_replace('__adminUser__', (string) $admin->id, $modalField['urls']['index'])
        );

        $this->actingAs($this->adminWithRole('user'), 'admin');
        $this->assertArrayNotHasKey('api_tokens', (new AdminModalDataMapper(new AdminUser))->mapper());
    }

    #[Test]
    public function the_modals_receive_the_token_tab_and_a_field_shown_in_it_on_a_saved_record_only(): void
    {
        $this->actingAs($this->adminWithRole('admin'), 'admin');

        $field = (new AdminModalDataMapper(new AdminUser))->mapper()['api_tokens'];
        $tabs = AdminSectionConfig::forSection('adminusers')->forModal()['tabs'];

        $this->assertSame([['context' => 'api_tokens', 'title' => 'API tokens', 'icon' => 'key']], $tabs);
        $this->assertSame('api_tokens', $field['context']);
        $this->assertTrue($field['saved_record_only']);
    }

    #[Test]
    public function the_modal_token_field_is_limited_to_the_operators_own_record_unless_they_are_a_super_user(): void
    {
        $admin = $this->adminWithRole('admin');

        $this->actingAs($admin, 'admin');
        $this->assertSame([$admin->id], new AdminModalDataMapper(new AdminUser)->mapper()['api_tokens']['record_ids_only']);

        $this->actingAs($this->adminWithRole('su'), 'admin');
        $this->assertNull(new AdminModalDataMapper(new AdminUser)->mapper()['api_tokens']['record_ids_only'] ?? null);
    }

    #[Test]
    public function the_edit_page_renders_the_token_field_in_its_own_tab(): void
    {
        $operator = $this->adminWithRole('admin');

        $response = $this->actingAs($operator, 'admin')
            ->get(admin_resolve_route('/edit/adminusers/'.$operator->id))
            ->assertOk()
            ->assertSee('<tabs-trigger value="api_tokens_tab">', false)
            ->assertSee('"ownerId":'.$operator->id, false);

        $content = $response->getContent();
        $tokenTab = strpos($content, '<tabs-content value="api_tokens_tab"');
        $this->assertNotFalse($tokenTab);
        $this->assertGreaterThan($tokenTab, strpos($content, '<admin-api-tokens'));
        $this->assertSame(1, substr_count($content, '<admin-api-tokens'));
    }

    #[Test]
    public function the_create_page_has_no_token_tab(): void
    {
        config(['eraCms.admin.list.section.adminusers.actions.create' => 1]);

        $this->actingAs($this->adminWithRole('admin'), 'admin')
            ->get(admin_resolve_route('/create/adminusers'))
            ->assertOk()
            ->assertDontSee('value="api_tokens_tab"', false)
            ->assertDontSee('<admin-api-tokens', false);
    }

    #[Test]
    public function an_operator_who_may_not_manage_the_records_tokens_sees_no_token_tab(): void
    {
        $record = $this->adminWithRole('admin');

        $this->actingAs($this->adminWithRole('admin'), 'admin')
            ->get(admin_resolve_route('/edit/adminusers/'.$record->id))
            ->assertOk()
            ->assertDontSee('value="api_tokens_tab"', false)
            ->assertDontSee('<admin-api-tokens', false);
    }

    /**
     * The field as the form and the profile modal receive it, for $viewer opening $record.
     *
     * @return array{ownerId: int|null, urls: array<string, string>}|null
     */
    private function tokenFieldOf(AdminUser $viewer, AdminUser $record): ?array
    {
        $this->actingAs($viewer, 'admin');

        return $record->fresh()->getFieldSpec()['api_tokens']['componentData'] ?? null;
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
