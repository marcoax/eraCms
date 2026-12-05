<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\Requests\GeneratorFormRequest;
use App\eraCms\Tools\CodeGeneratorHelper;
use App\Models\AdminUser;
use App\Models\Example;
use App\Models\ExampleTranslation;
use App\Models\Role;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminApiGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.admin.list.section.examples.roles' => ['su', 'admin']]);

        $this->adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $this->adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
    }

    #[Test]
    public function it_generates_a_code_with_the_length_and_type_of_the_recipe(): void
    {
        $response = $this->generate(['section' => 'examples', 'field' => 'code', 'value' => 'PRE-']);

        $response->assertOk();
        $code = $response->json('data');
        $this->assertStringStartsWith('PRE-', $code);
        $this->assertSame(14, strlen($code));
        $this->assertMatchesRegularExpression('/^PRE-[a-zA-Z]{10}$/', $code);
    }

    #[Test]
    public function it_generates_a_password_with_the_length_and_type_of_the_recipe(): void
    {
        $response = $this->generate(['section' => 'examples', 'field' => 'password']);

        $response->assertOk();
        $this->assertPassword($response->json('data'));
    }

    #[Test]
    public function it_ignores_a_recipe_sent_by_the_client(): void
    {
        $response = $this->generate([
            'section' => 'examples',
            'field' => 'password',
            'data' => ['length' => 500, 'type' => 'number', 'generator' => 'delete', 'model' => 'AdminUser'],
        ]);

        $response->assertOk();
        $this->assertPassword($response->json('data'));
    }

    #[Test]
    public function it_caps_the_prefix_the_operator_types(): void
    {
        $this->generate([
            'section' => 'examples',
            'field' => 'code',
            'value' => str_repeat('a', GeneratorFormRequest::MAX_VALUE_LENGTH + 1),
        ])->assertStatus(422)->assertJsonValidationErrors('value');
    }

    #[Test]
    public function it_answers_not_found_for_an_unknown_section(): void
    {
        $this->generate(['section' => 'nonexistent', 'field' => 'code'])->assertNotFound();
    }

    #[Test]
    public function it_answers_not_found_for_an_unknown_field(): void
    {
        $this->generate(['section' => 'examples', 'field' => 'nonexistent'])->assertNotFound();
    }

    #[Test]
    public function it_answers_not_found_for_a_field_that_is_not_a_generated_field(): void
    {
        $this->generate(['section' => 'examples', 'field' => 'title'])->assertNotFound();
    }

    #[Test]
    public function it_answers_forbidden_without_a_role_on_the_section(): void
    {
        Config::set('eraCms.admin.list.section.examples.roles', ['su']);

        $this->generate(['section' => 'examples', 'field' => 'code'])->assertForbidden();
    }

    #[Test]
    public function it_answers_not_found_for_a_generated_field_closed_to_the_admin_user(): void
    {
        $this->bindExampleWithFieldSpec(function (array $spec): array {
            $spec['code']['roles'] = ['su'];

            return $spec;
        });

        $this->generate(['section' => 'examples', 'field' => 'code'])->assertNotFound();
    }

    #[Test]
    public function it_falls_back_to_the_default_length_when_the_recipe_declares_none(): void
    {
        $this->bindExampleWithFieldSpec(function (array $spec): array {
            unset($spec['code']['componentData']['length']);

            return $spec;
        });

        $response = $this->generate(['section' => 'examples', 'field' => 'code']);

        $response->assertOk();
        $this->assertSame(10, strlen($response->json('data')));
    }

    #[Test]
    public function it_retries_until_the_token_is_free_when_the_recipe_asks_for_a_unique_one(): void
    {
        foreach (range(0, 7) as $digit) {
            Example::factory()->create(['color' => (string) $digit]);
        }

        $this->bindExampleWithFieldSpec(function (array $spec): array {
            $spec['color'] = [
                'componentName' => 'generator-input-component',
                'componentData' => [
                    'length' => 1,
                    'type' => 'number',
                    'unique' => true,
                    'usePrefix' => false,
                ],
            ];

            return $spec;
        });

        $response = $this->generate(['section' => 'examples', 'field' => 'color']);

        $response->assertOk();
        $this->assertContains($response->json('data'), ['8', '9']);
    }

    #[Test]
    public function an_occupied_one_digit_space_exhausts_unique_generation(): void
    {
        foreach (range(0, 9) as $digit) {
            Example::factory()->create(['color' => (string) $digit]);
        }

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('unable to generate a unique code after 100 attempts');

        (new CodeGeneratorHelper)->handleGenerator([
            'model' => 'Example', 'field' => 'color', 'length' => 1,
            'type' => 'number', 'unique' => true, 'usePrefix' => false,
        ]);
    }

    private function assertPassword(string $password): void
    {
        $this->assertSame(15, strlen($password));
        foreach (['/[a-z]/', '/[A-Z]/', '/[0-9]/', '/[^a-zA-Z0-9]/'] as $pattern) {
            $this->assertMatchesRegularExpression($pattern, $password);
        }
    }

    /**
     * Resolve the `examples` model to one whose field spec the given callback rewrites.
     *
     * @param  Closure(array<string, mixed>): array<string, mixed>  $mutate
     */
    private function bindExampleWithFieldSpec(Closure $mutate): void
    {
        $double = new class extends Example
        {
            /** @var Closure(array<string, mixed>): array<string, mixed>|null */
            public static ?Closure $mutate = null;

            protected $table = 'examples';

            /** The anonymous class name resolves to no translation model of its own. */
            protected $translationModel = ExampleTranslation::class;

            protected $translationForeignKey = 'example_id';

            public function getFieldSpec(): array
            {
                return (self::$mutate)(parent::getFieldSpec());
            }
        };

        $double::$mutate = $mutate;

        $this->app->bind(Example::class, fn (): Example => new ($double::class));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function generate(array $payload): TestResponse
    {
        return $this->actingAs($this->adminUser, 'admin')
            ->postJson(route('admin.api.generator'), $payload);
    }
}
