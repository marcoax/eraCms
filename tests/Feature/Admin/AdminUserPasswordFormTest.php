<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\Helpers\AdminModalDataMapper;
use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminUserPasswordFormTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $actingAdmin;

    private Role $role;

    protected function setUp(): void
    {
        parent::setUp();

        $this->getAdminOptionSetUp();
        $this->actingAdmin = AdminUser::factory()->create(['locale' => 'it']);
        $this->role = Role::factory()->create(['name' => 'admin', 'level' => 10]);
        $this->actingAdmin->roles()->attach($this->role);
        $this->actingAs($this->actingAdmin, 'admin');
    }

    #[Test]
    public function admin_user_form_shows_password_confirmation(): void
    {
        $response = $this->get(route('admin_create', ['section' => 'adminusers']))->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $inputs = (new \DOMXPath($document))->query('//base-password[@name="password_confirmation"]');

        $this->assertCount(1, $inputs);
        $this->assertSame('new-password', $inputs->item(0)->getAttribute('autocomplete'));
    }

    #[Test]
    public function creation_saves_the_password_and_role(): void
    {
        $data = $this->validPayload();

        $this->postJson(route('admin.crud.create', ['section' => 'adminusers', 'model' => 'AdminUser']), $data)
            ->assertOk();

        $adminUser = AdminUser::where('email', $data['email'])->firstOrFail();

        $this->assertTrue(Hash::check($data['password'], $adminUser->password));
        $this->assertTrue($adminUser->roles()->whereKey($this->role->id)->exists());
    }

    #[Test]
    public function creation_requires_a_password(): void
    {
        $data = $this->validPayload();
        unset($data['password'], $data['password_confirmation']);

        $this->postJson(route('admin.crud.create', ['section' => 'adminusers', 'model' => 'AdminUser']), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    #[Test]
    public function creation_rejects_a_mismatched_confirmation(): void
    {
        $this->postJson(route('admin.crud.create', ['section' => 'adminusers', 'model' => 'AdminUser']), $this->validPayload([
            'password_confirmation' => 'Different@Password1',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    #[Test]
    public function duplicate_email_error_is_translated(): void
    {
        $this->postJson(route('admin.crud.create', ['section' => 'adminusers', 'model' => 'AdminUser']), $this->validPayload([
            'email' => $this->actingAdmin->email,
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'L\'email scelta è già presente');
    }

    #[Test]
    public function update_accepts_an_omitted_password(): void
    {
        $password = 'Original@Password1';
        $adminUser = AdminUser::factory()->create(['password' => $password]);
        $adminUser->roles()->attach($this->role);
        $data = $this->validPayload([
            'first_name' => $adminUser->first_name,
            'last_name' => $adminUser->last_name,
            'email' => $adminUser->email,
        ]);
        unset($data['password'], $data['password_confirmation']);

        $this->postJson(route('admin.crud.update', ['section' => 'adminusers', 'model' => 'AdminUser', 'id' => $adminUser]), $data)
            ->assertOk();

        $this->assertTrue(Hash::check($password, $adminUser->fresh()->password));
    }

    #[Test]
    public function update_accepts_an_empty_password(): void
    {
        $adminUser = AdminUser::factory()->create(['password' => 'Original@Password1']);
        $adminUser->roles()->attach($this->role);
        $hash = $adminUser->password;

        $this->postJson(route('admin.crud.update', ['section' => 'adminusers', 'model' => 'AdminUser', 'id' => $adminUser]), $this->validPayload([
            'first_name' => 'Renamed administrator',
            'email' => $adminUser->email,
            'password' => '',
            'password_confirmation' => '',
        ]))->assertOk();

        $this->assertSame('Renamed administrator', $adminUser->fresh()->first_name);
        $this->assertSame($hash, $adminUser->fresh()->password);
    }

    #[Test]
    public function quick_edit_changes_the_password_when_the_confirmation_matches(): void
    {
        $adminUser = AdminUser::factory()->create(['password' => 'Original@Password1']);
        $adminUser->roles()->attach($this->role);

        $this->postJson(route('admin.crud.update', ['section' => 'adminusers', 'model' => 'AdminUser', 'id' => $adminUser]), $this->validPayload([
            'first_name' => $adminUser->first_name,
            'last_name' => $adminUser->last_name,
            'email' => $adminUser->email,
            'password' => 'Changed@Password1',
            'password_confirmation' => 'Changed@Password1',
        ]))->assertOk();

        $this->assertTrue(Auth::guard('admin')->once(['email' => $adminUser->email, 'password' => 'Changed@Password1']));
        $this->assertFalse(Hash::check('Original@Password1', $adminUser->fresh()->password));
    }

    #[Test]
    public function quick_edit_rejects_a_mismatched_confirmation_and_keeps_the_password(): void
    {
        $adminUser = AdminUser::factory()->create(['password' => 'Original@Password1']);
        $adminUser->roles()->attach($this->role);
        $hash = $adminUser->password;

        $this->postJson(route('admin.crud.update', ['section' => 'adminusers', 'model' => 'AdminUser', 'id' => $adminUser]), $this->validPayload([
            'first_name' => $adminUser->first_name,
            'last_name' => $adminUser->last_name,
            'email' => $adminUser->email,
            'password' => 'Changed@Password1',
            'password_confirmation' => 'Different@Password1',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertSame($hash, $adminUser->fresh()->password);
    }

    #[Test]
    public function quick_edit_config_asks_for_the_password_confirmation(): void
    {
        $config = (new AdminModalDataMapper(new AdminUser))->mapper();

        $this->assertTrue($config['password']['show_confirm']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'New',
            'last_name' => 'Administrator',
            'email' => 'new-administrator@example.com',
            'role' => [$this->role->id],
            'locale' => 'en',
            'password' => 'Valid@Password1',
            'password_confirmation' => 'Valid@Password1',
            'is_active' => true,
        ], $overrides);
    }
}
