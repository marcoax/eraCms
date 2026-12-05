<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserPasswordFormTest extends TestCase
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
    public function creation_requires_a_password(): void
    {
        $data = $this->validPayload();
        unset($data['password'], $data['password_confirmation']);

        $this->postJson(route('admin.crud.create', ['section' => 'users', 'model' => 'User']), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    #[Test]
    public function a_user_is_saved_without_a_company_code(): void
    {
        $data = $this->validPayload();
        unset($data['company_code']);

        $this->postJson(route('admin.crud.create', ['section' => 'users', 'model' => 'User']), $data)->assertOk();

        $this->assertNull(User::where('email', $data['email'])->sole()->company_code);
    }

    #[Test]
    public function edit_form_makes_the_password_optional(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;
        $response = $this->get(route('admin_edit', ['section' => 'users', 'id' => $user->id]))->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $inputs = (new \DOMXPath($document))->query('//base-password[@name="password"]');
        $this->assertCount(1, $inputs);
        $this->assertFalse($inputs->item(0)->hasAttribute('required'));

        $payload = $this->validPayload(['email' => $user->email, 'firstname' => 'Renamed customer']);
        unset($payload['password'], $payload['password_confirmation']);
        $this->postJson(route('admin.crud.update', ['section' => 'users', 'model' => 'User', 'id' => $user->id]), $payload)->assertOk();

        $this->assertSame('Renamed customer', $user->fresh()->firstname);
        $this->assertSame($hash, $user->fresh()->password);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'firstname' => 'New',
            'lastname' => 'Customer',
            'company_name' => 'Acme',
            'company_code' => 'ACME01',
            'email' => 'new-customer@example.com',
            'role' => [$this->role->id],
            'gender' => 'M',
            'password' => 'Valid@Password1',
            'password_confirmation' => 'Valid@Password1',
            'is_active' => true,
        ], $overrides);
    }
}
