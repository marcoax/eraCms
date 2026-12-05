<?php

namespace Tests\Feature\Api\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The Admin API admits an operator's Bearer token only, while the operator is active and holds
 * a token role; the website API refuses operator tokens, and website identities never pass here.
 */
class AdminApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const string PROBE = '/api/admin/v1/__probe/authentication';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'admin-api'])->get(self::PROBE, fn () => response()->json(['id' => auth('admin-api')->id()]));
    }

    #[Test]
    public function an_operator_token_is_accepted(): void
    {
        $operator = $this->operatorWithRole('admin');

        $this->withToken($operator->createToken('Script')->plainTextToken)
            ->getJson(self::PROBE)
            ->assertOk()
            ->assertJsonPath('id', $operator->id);
    }

    #[Test]
    public function a_revoked_token_is_refused(): void
    {
        $operator = $this->operatorWithRole('admin');
        $newToken = $operator->createToken('Script');
        $newToken->accessToken->delete();

        $this->withToken($newToken->plainTextToken)->getJson(self::PROBE)->assertUnauthorized();
    }

    #[Test]
    public function a_deactivated_operator_is_refused_until_reactivated(): void
    {
        $operator = $this->operatorWithRole('admin');
        $plainTextToken = $operator->createToken('Script')->plainTextToken;

        $operator->update(['is_active' => 0]);
        $this->withToken($plainTextToken)->getJson(self::PROBE)->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $operator->update(['is_active' => 1]);
        $this->withToken($plainTextToken)->getJson(self::PROBE)->assertOk();
    }

    #[Test]
    public function an_operator_without_a_token_role_is_refused(): void
    {
        $operator = $this->operatorWithRole('user');

        $this->withToken($operator->createToken('Script')->plainTextToken)
            ->getJson(self::PROBE)
            ->assertUnauthorized();
    }

    #[Test]
    public function a_website_user_token_is_refused(): void
    {
        $user = User::factory()->create();

        $this->withToken($user->createToken('App')->plainTextToken)
            ->getJson(self::PROBE)
            ->assertUnauthorized();
    }

    #[Test]
    public function a_website_user_session_is_refused(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->withHeader('Referer', 'http://localhost')
            ->getJson(self::PROBE)
            ->assertUnauthorized();
    }

    #[Test]
    public function an_operator_token_is_refused_by_the_website_api(): void
    {
        $operator = $this->operatorWithRole('admin');

        $this->withToken($operator->createToken('Script')->plainTextToken)
            ->getJson(route('developer.user.show'))
            ->assertUnauthorized();
    }

    #[Test]
    public function a_refusal_is_a_json_api_error(): void
    {
        $this->getJson(self::PROBE)
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('errors.0.status', '401')
            ->assertJsonPath('errors.0.detail', __('api.errors.authentication_required'));
    }

    private function operatorWithRole(string $role): AdminUser
    {
        $operator = AdminUser::factory()->create(['is_active' => 1]);
        $operator->roles()->attach(
            Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 10])
        );

        return $operator;
    }
}
