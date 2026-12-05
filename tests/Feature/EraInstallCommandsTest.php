<?php

namespace Tests\Feature;

use App\Console\Commands\EraDbInstall;
use App\Console\Commands\Support\DatabaseConnectionVerifier;
use App\Console\Kernel as ConsoleKernel;
use App\eraCms\Tools\PasswordRules;
use App\Models\AdminUser;
use App\Models\Role;
use ArrayObject;
use Closure;
use Dotenv\Dotenv;
use Illuminate\Console\Command;
use Illuminate\Console\OutputStyle;
use Illuminate\Contracts\Console\Kernel as ConsoleKernelContract;
use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use Laravel\Prompts\Prompt;
use Mockery;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Tests\TestCase;

class EraInstallCommandsTest extends TestCase
{
    use RefreshDatabase;

    private const array DATABASE_PROMPT_ANSWERS = [
        'host' => ['prompt' => 'Database host', 'answer' => 'db.example.com'],
        'port' => ['prompt' => 'Database port', 'answer' => '3307'],
        'database' => ['prompt' => 'Database name', 'answer' => 'eracms'],
        'username' => ['prompt' => 'Database username', 'answer' => 'era'],
        'password' => ['prompt' => 'Database password (leave empty to keep the current one)', 'answer' => 'database-password'],
    ];

    /**
     * eracms:configure-database switches the default connection to mysql: the test transaction stays on the suite's own.
     *
     * @var list<string>
     */
    protected array $connectionsToTransact = ['sqlite'];

    /** @var list<string> */
    private array $temporaryEnvironmentFiles = [];

    /** @var list<string> */
    private array $temporaryDirectories = [];

    /** @var array{server: array<string, mixed>, env: array<string, mixed>, putenv: array<string, string>}|null */
    private ?array $declaredEnvironmentSnapshot = null;

    /**
     * phpunit.xml and .env.testing declare DB_* variables that the database step would take for server variables and refuse to contradict.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->undeclareEnvironment('DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD');
    }

    protected function tearDown(): void
    {
        Str::createRandomStringsNormally();
        $this->restoreDeclaredEnvironment();

        foreach ($this->temporaryEnvironmentFiles as $file) {
            @unlink($file);
        }

        foreach ($this->temporaryDirectories as $directory) {
            @rmdir($directory);
        }

        parent::tearDown();
    }

    private function suRole(): Role
    {
        return Role::factory()->create([
            'name' => 'su',
            'display_name' => 'super user',
            'description' => 'can do all',
            'level' => 10,
        ]);
    }

    #[Test]
    public function installation_files_do_not_ship_a_reusable_administrator_credential(): void
    {
        $sql = file_get_contents(base_path('db/era_install.sql'));
        $readme = file_get_contents(base_path('README.md'));

        $this->assertIsString($sql);
        $this->assertIsString($readme);
        $this->assertStringNotContainsString('cmsadmin@eracms.com', $sql);
        $this->assertStringNotContainsString('INSERT INTO `adminusers`', $sql);
        $this->assertStringNotContainsString('INSERT INTO `adminuser_role`', $sql);
        $this->assertStringNotContainsString('Password@2024', $readme);
    }

    #[Test]
    public function installation_files_do_not_ship_any_sanctum_token(): void
    {
        $sql = file_get_contents(base_path('db/era_install.sql'));

        $this->assertIsString($sql);
        $this->assertStringContainsString('CREATE TABLE `personal_access_tokens`', $sql);

        $matched = preg_match(
            '/LOCK TABLES `personal_access_tokens` WRITE;(.*?)UNLOCK TABLES;/s',
            $sql,
            $matches,
        );

        $this->assertSame(1, $matched, 'The data section for [personal_access_tokens] is missing from the installation dump.');
        $this->assertStringNotContainsString('INSERT INTO', $matches[1]);
    }

    #[Test]
    public function create_admin_creates_the_first_administrator_with_the_su_role(): void
    {
        $role = $this->suRole();

        $this->artisan('eracms:create-admin')
            ->expectsQuestion('First name', 'Marco')
            ->expectsQuestion('Last name', 'Asperti')
            ->expectsQuestion('First Administrator email', 'boss@example.com')
            ->expectsQuestion('First Administrator password', 'StrongPass@2026')
            ->expectsQuestion('Confirm password', 'StrongPass@2026')
            ->assertExitCode(0);

        $admin = AdminUser::where('email', 'boss@example.com')->first();

        $this->assertNotNull($admin);
        $this->assertSame('Marco', $admin->first_name);
        $this->assertSame('Asperti', $admin->last_name);
        $this->assertTrue($admin->roles->contains($role->id));
        $this->assertNotSame('StrongPass@2026', $admin->password);
        $this->assertTrue(Hash::check('StrongPass@2026', $admin->password));
    }

    #[Test]
    public function create_admin_aborts_when_any_administrator_already_exists(): void
    {
        $this->suRole();
        AdminUser::factory()->create(['email' => 'existing@example.com']);

        $this->artisan('eracms:create-admin')
            ->expectsOutputToContain('already exists')
            ->assertExitCode(1);

        $this->assertSame(1, AdminUser::count());
    }

    #[Test]
    public function create_admin_rejects_mismatched_passwords(): void
    {
        $this->suRole();

        $this->artisan('eracms:create-admin')
            ->expectsQuestion('First name', 'Marco')
            ->expectsQuestion('Last name', 'Asperti')
            ->expectsQuestion('First Administrator email', 'boss@example.com')
            ->expectsQuestion('First Administrator password', 'StrongPass@2026')
            ->expectsQuestion('Confirm password', 'different1')
            ->assertExitCode(1);

        $this->assertFalse(AdminUser::where('email', 'boss@example.com')->exists());
    }

    #[Test]
    public function create_admin_rejects_a_password_that_does_not_meet_the_application_policy(): void
    {
        $this->suRole();

        $this->artisan('eracms:create-admin')
            ->expectsQuestion('First name', 'Marco')
            ->expectsQuestion('Last name', 'Asperti')
            ->expectsQuestion('First Administrator email', 'boss@example.com')
            ->expectsQuestion('First Administrator password', 'password1')
            ->expectsQuestion('Confirm password', 'password1')
            ->assertExitCode(1);

        $this->assertFalse(AdminUser::query()->exists());
    }

    /**
     * @return array<string, array{firstName: string, lastName: string, email: string}>
     */
    public static function invalidFirstAdministratorIdentityProvider(): array
    {
        return [
            'missing first name' => ['firstName' => '', 'lastName' => 'Asperti', 'email' => 'boss@example.com'],
            'oversized last name' => ['firstName' => 'Marco', 'lastName' => Str::repeat('A', 256), 'email' => 'boss@example.com'],
            'malformed email' => ['firstName' => 'Marco', 'lastName' => 'Asperti', 'email' => 'not-an-email'],
        ];
    }

    #[Test]
    #[DataProvider('invalidFirstAdministratorIdentityProvider')]
    public function create_admin_rejects_invalid_identity_details(string $firstName, string $lastName, string $email): void
    {
        $this->suRole();

        $this->artisan('eracms:create-admin')
            ->expectsQuestion('First name', $firstName)
            ->expectsQuestion('Last name', $lastName)
            ->expectsQuestion('First Administrator email', $email)
            ->expectsQuestion('First Administrator password', 'StrongPass@2026')
            ->expectsQuestion('Confirm password', 'StrongPass@2026')
            ->assertExitCode(1);

        $this->assertFalse(AdminUser::query()->exists());
    }

    #[Test]
    public function create_admin_is_blocked_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('eracms:create-admin')
            ->expectsOutputToContain('production')
            ->assertExitCode(1);
    }

    #[Test]
    public function create_admin_fails_when_the_su_role_is_missing(): void
    {
        $this->artisan('eracms:create-admin')
            ->expectsQuestion('First name', 'Marco')
            ->expectsQuestion('Last name', 'Asperti')
            ->expectsQuestion('First Administrator email', 'boss@example.com')
            ->expectsOutputToContain('role is missing')
            ->assertExitCode(1);

        $this->assertFalse(AdminUser::query()->exists());
    }

    #[Test]
    public function dashboard_groups_configuration_runs_only_locally(): void
    {
        $this->app['env'] = 'staging';

        $this->artisan('eracms:configure-dashboard-groups')
            ->expectsOutputToContain('runs only in a local environment')
            ->assertExitCode(1);
    }

    #[Test]
    public function database_install_is_blocked_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('eracms:seed')
            ->expectsOutputToContain('cannot run in a production environment')
            ->assertExitCode(1);
    }

    #[Test]
    public function database_install_returns_success_after_importing_the_seed(): void
    {
        $seedPath = tempnam(sys_get_temp_dir(), 'eracms-seed-');
        $this->assertNotFalse($seedPath);
        file_put_contents($seedPath, 'CREATE TABLE installer_probe (id INTEGER);');

        $command = new class($seedPath) extends EraDbInstall
        {
            public function __construct(private readonly string $testSeedPath)
            {
                parent::__construct();
                $this->setName('eracms:test-seed');
            }

            public function checkIfDbIsAlreadyInstalled(): bool
            {
                return false;
            }

            public function getSeedPath(): string
            {
                return $this->testSeedPath;
            }
        };

        /** @var ConsoleKernel $kernel */
        $kernel = $this->app->make(ConsoleKernelContract::class);
        $kernel->registerCommand($command);

        try {
            $this->artisan('eracms:test-seed')->assertExitCode(0);
            $this->assertTrue(Schema::hasTable('installer_probe'));
        } finally {
            @unlink($seedPath);
        }
    }

    #[Test]
    public function guided_install_refuses_a_database_with_any_existing_table(): void
    {
        $this->useTemporaryEnvironmentFile('');
        Schema::drop('users');
        $this->registerInstallerStep('eracms:seed', '', Command::SUCCESS, fn () => $this->fail('The seed ran on a populated database.'));
        $this->registerInstallerStep('doctor', '', Command::SUCCESS, fn () => $this->fail('Doctor ran after the install was refused.'));

        $this->artisan('eracms:install')
            ->expectsOutputToContain('already installed')
            ->assertExitCode(1);
    }

    #[Test]
    public function guided_install_description_mentions_the_final_diagnostic_check(): void
    {
        $this->artisan('help', ['command_name' => 'eracms:install'])
            ->expectsOutputToContain('final diagnostic check')
            ->assertExitCode(0);
    }

    #[Test]
    public function guided_install_force_reinstalls_an_existing_database(): void
    {
        $originalContents = "DB_HOST=127.0.0.1\n";
        $envPath = $this->useTemporaryEnvironmentFile($originalContents);
        $this->registerInstallerStep('eracms:configure-database', '', Command::FAILURE, fn () => $this->fail('The reinstall tried to configure the database again.'));
        $this->registerForceAwareSeedStep();
        $this->registerInstallerStep('eracms:configure-password-min-length', 'password step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure', 'features step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:create-admin', 'administrator step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-admin-path', 'path step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-cors-origins', 'cors step complete', Command::SUCCESS);
        $this->registerInstallerStep('doctor', 'doctor diagnostic report', Command::SUCCESS);

        $this->artisan('eracms:install', ['--force' => true])
            ->expectsOutputToContain('forced database step complete')
            ->doesntExpectOutputToContain('already installed')
            ->expectsOutputToContain('password step complete')
            ->expectsOutputToContain('features step complete')
            ->expectsOutputToContain('administrator step complete')
            ->expectsOutputToContain('path step complete')
            ->expectsOutputToContain('cors step complete')
            ->expectsOutputToContain('doctor diagnostic report')
            ->expectsOutputToContain('eraCms installed successfully.')
            ->assertExitCode(0);

        $this->assertSame($originalContents, file_get_contents($envPath));
    }

    #[Test]
    public function guided_install_is_blocked_in_production(): void
    {
        $this->app['env'] = 'production';
        $doctorRuns = 0;
        $this->registerInstallerStep('doctor', 'doctor must not run', Command::SUCCESS, function () use (&$doctorRuns): void {
            $doctorRuns++;
        });

        $this->artisan('eracms:install', ['--force' => true])
            ->expectsOutputToContain('cannot run in a production environment')
            ->doesntExpectOutputToContain('doctor must not run')
            ->assertExitCode(1);

        $this->assertSame(0, $doctorRuns);
    }

    #[Test]
    public function guided_install_runs_doctor_as_the_final_health_gate(): void
    {
        $envPath = $this->useTemporaryEnvironmentDirectory("APP_ENV=local\nAPP_KEY=\nDB_HOST=template-host\n");
        $existingContents = "APP_ENV=local\nAPP_KEY=\nDB_HOST=existing-host\n";
        $this->assertNotFalse(file_put_contents($envPath, $existingContents));
        $this->registerInstallerStep('eracms:configure-database', '', Command::FAILURE, fn () => $this->fail('An existing .env triggered database setup.'));
        $this->registerInstallerStep('key:generate', '', Command::FAILURE, fn () => $this->fail('An existing .env triggered key generation.'));
        $doctorRuns = 0;
        $this->registerInstallerStep('eracms:seed', 'database step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-password-min-length', 'password step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure', 'features step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:create-admin', 'administrator step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-admin-path', 'path step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-cors-origins', 'cors step complete', Command::SUCCESS);
        $this->registerInstallerStep('doctor', 'doctor diagnostic report', Command::SUCCESS, function () use (&$doctorRuns): void {
            $doctorRuns++;
        });
        Schema::shouldReceive('getTables')->once()->andReturn([]);

        $this->artisan('eracms:install')
            ->doesntExpectOutputToContain('.env created from .env.example')
            ->expectsOutputToContain('database step complete')
            ->expectsOutputToContain('password step complete')
            ->expectsOutputToContain('features step complete')
            ->expectsOutputToContain('administrator step complete')
            ->expectsOutput('path step complete')
            ->expectsOutput('cors step complete')
            ->expectsOutput('doctor diagnostic report')
            ->expectsOutput('eraCms installed successfully.')
            ->assertExitCode(0);

        $this->assertSame(1, $doctorRuns);
        $this->assertSame($existingContents, file_get_contents($envPath));
    }

    #[Test]
    public function guided_install_fails_when_doctor_reports_diagnostic_problems(): void
    {
        $doctorRuns = 0;
        $this->registerInstallerStep('eracms:seed', 'database step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-password-min-length', 'password step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure', 'features step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:create-admin', 'administrator step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-admin-path', 'path step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-cors-origins', 'cors step complete', Command::SUCCESS);
        $this->registerInstallerStep('doctor', 'doctor diagnostic failure report', Command::FAILURE, function () use (&$doctorRuns): void {
            $doctorRuns++;
        });
        Schema::shouldReceive('getTables')->once()->andReturn([]);

        $this->artisan('eracms:install')
            ->expectsOutput('doctor diagnostic failure report')
            ->expectsOutput('Installation steps completed, but diagnostic checks failed. Resolve the reported issues, then rerun [php artisan doctor].')
            ->doesntExpectOutputToContain('eraCms installed successfully.')
            ->doesntExpectOutputToContain('reinstall')
            ->doesntExpectOutputToContain('--force')
            ->doesntExpectOutputToContain('php artisan eracms:install')
            ->assertExitCode(1);

        $this->assertSame(1, $doctorRuns);
    }

    #[Test]
    public function guided_install_stops_when_a_required_step_fails(): void
    {
        $doctorRuns = 0;
        $this->registerInstallerStep('eracms:seed', 'database step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-password-min-length', 'password step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure', 'features step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:create-admin', 'administrator step failed', Command::FAILURE);
        $this->registerInstallerStep('eracms:configure-admin-path', 'path step must not run', Command::SUCCESS);
        $this->registerInstallerStep('doctor', 'doctor must not run', Command::SUCCESS, function () use (&$doctorRuns): void {
            $doctorRuns++;
        });
        Schema::shouldReceive('getTables')->once()->andReturn([]);

        $this->artisan('eracms:install')
            ->expectsOutputToContain('database step complete')
            ->expectsOutputToContain('administrator step failed')
            ->doesntExpectOutputToContain('path step must not run')
            ->doesntExpectOutputToContain('doctor must not run')
            ->expectsOutputToContain('php artisan eracms:create-admin')
            ->assertExitCode(1);

        $this->assertSame(0, $doctorRuns);
    }

    #[Test]
    public function guided_install_offers_all_eligible_choices_checked_and_leaves_the_list_untouched_on_enter(): void
    {
        $fixture = (string) file_get_contents(base_path('tests/Fixtures/Admin/list.php'));
        $listPath = $this->useTemporaryListConfig($fixture);
        $expectedChoices = $this->expectedDashboardGroupChoices($listPath);

        $run = $this->runLocalInstallChoosingDashboardGroups(null);

        $this->assertSame(Command::SUCCESS, $run['exitCode']);
        $choices = $run['choices'];
        $this->assertNotNull($choices);
        ksort($choices);
        ksort($expectedChoices);
        $this->assertSame($expectedChoices, $choices);
        $this->assertEqualsCanonicalizing(array_keys($expectedChoices), explode(',', (string) $run['default']));
        $this->assertSame(['dashboard groups prompt', 'create admin', 'doctor'], $run['events']);
        $this->assertSame($fixture, file_get_contents($listPath));
    }

    #[Test]
    public function guided_install_hides_an_unchecked_group_and_restores_the_file_when_it_is_checked_again_on_a_forced_reinstall(): void
    {
        $fixture = (string) file_get_contents(base_path('tests/Fixtures/Admin/list.php'));
        $listPath = $this->useTemporaryListConfig($fixture);
        $choices = $this->expectedDashboardGroupChoices($listPath);
        $withoutShop = array_keys(array_diff_key($choices, ['shop' => true]));

        $hidden = $this->runLocalInstallChoosingDashboardGroups($withoutShop);

        $this->assertSame(Command::SUCCESS, $hidden['exitCode']);
        $this->assertSame(['dashboard groups prompt', 'create admin', 'doctor'], $hidden['events']);
        $this->assertSame(
            str_replace("'shop' => ['label' => 'admin.label.shop_group'],", "'shop' => ['label' => 'admin.label.shop_group', 'hidden' => true],", $fixture),
            $hidden['listAtDoctor'],
        );
        $this->assertSame($hidden['listAtDoctor'], file_get_contents($listPath));
        $this->assertTrue((require $listPath)['groups']['shop']['hidden']);

        $restored = $this->runLocalInstallChoosingDashboardGroups(array_keys($choices));

        $this->assertEqualsCanonicalizing($withoutShop, explode(',', (string) $restored['default']));
        $this->assertSame(Command::SUCCESS, $restored['exitCode']);
        $this->assertSame($fixture, $restored['listAtDoctor']);
        $this->assertSame($fixture, file_get_contents($listPath));
    }

    #[Test]
    public function guided_install_hides_an_unchecked_group_on_a_first_local_installation_before_doctor_runs(): void
    {
        $fixture = (string) file_get_contents(base_path('tests/Fixtures/Admin/list.php'));
        $listPath = $this->useTemporaryListConfig($fixture);
        $choices = $this->expectedDashboardGroupChoices($listPath);
        $expectedList = require $listPath;
        $expectedList['groups']['shop']['hidden'] = true;

        $run = $this->runLocalInstallChoosingDashboardGroups(array_keys(array_diff_key($choices, ['shop' => true])), firstInstallation: true);

        $this->assertSame(Command::SUCCESS, $run['exitCode']);
        $this->assertStringContainsString('.env created from .env.example', $run['output']);
        $this->assertStringContainsString('database step complete', $run['output']);
        $this->assertStringNotContainsString('forced database step complete', $run['output']);
        $this->assertSame('local', $this->app->environment());
        $this->assertSame(['dashboard groups prompt', 'create admin', 'doctor'], $run['events']);
        $this->assertSame($expectedList, require $listPath);
        $this->assertSame(file_get_contents($listPath), $run['listAtDoctor']);
    }

    #[Test]
    public function guided_install_hides_an_unchecked_section_after_its_group_entry_and_leaves_its_group_shown(): void
    {
        $fixture = (string) file_get_contents(base_path('tests/Fixtures/Admin/list.php'));
        $listPath = $this->useTemporaryListConfig($fixture);
        $choices = $this->expectedDashboardGroupChoices($listPath);

        $run = $this->runLocalInstallChoosingDashboardGroups(array_keys(array_diff_key($choices, ['products' => true])));

        $this->assertSame(Command::SUCCESS, $run['exitCode']);
        $this->assertSame(
            preg_replace("/(        'products' => \\[\\n(?:            .*\\n)*?            'section' => 'shop',\\n)/", "$1            'hidden' => true,\n", $fixture, 1),
            file_get_contents($listPath),
        );
        $list = require $listPath;
        $this->assertTrue($list['section']['products']['hidden']);
        $this->assertArrayNotHasKey('hidden', $list['groups']['shop']);
    }

    #[Test]
    public function guided_install_names_a_section_whose_declaration_is_not_recognisable_and_writes_nothing(): void
    {
        $list = "<?php\n\nreturn [\n    'groups' => [\n        'shop' => ['label' => 'admin.label.shop_group'],\n    ],\n    'section' => [\n        'products' => ['model' => 'Product', 'section' => 'shop'],\n    ],\n];\n";
        $listPath = $this->useTemporaryListConfig($list);

        $run = $this->runLocalInstallChoosingDashboardGroups(['shop']);

        $this->assertSame(Command::FAILURE, $run['exitCode']);
        $this->assertSame($list, file_get_contents($listPath));
        $this->assertStringContainsString("The Admin Section [products] could not be updated in config/eraCms/admin/list.php: set 'hidden' => true after its 'section' entry by hand", $run['output']);
    }

    #[Test]
    public function guided_install_keeps_hand_written_cms_media_and_administration_flags_out_of_the_choices(): void
    {
        $list = "<?php\n\nreturn [\n    'groups' => [\n        'cms' => ['label' => 'admin.label.cms_group', 'hidden' => true],\n        'media' => ['label' => 'admin.label.media_group', 'hidden' => true],\n        'admincms' => ['label' => 'admin.label.admincms_group'],\n        // Store\n        'shop' => ['label' => 'admin.label.shop_group'],\n    ],\n];\n";
        $listPath = $this->useTemporaryListConfig($list);

        $run = $this->runLocalInstallChoosingDashboardGroups(null);

        $this->assertSame(['shop' => 'Shop'], $run['choices']);
        $this->assertSame(Command::SUCCESS, $run['exitCode']);
        $this->assertSame($list, file_get_contents($listPath));
    }

    #[Test]
    public function guided_install_writes_nothing_and_skips_doctor_when_a_group_declaration_is_not_recognisable(): void
    {
        $list = "<?php\n\nreturn [\n    'groups' => [\n        'shop' => [\n            'label' => 'admin.label.shop_group',\n        ],\n        'users' => ['label' => 'admin.label.users_group'],\n    ],\n];\n";
        $listPath = $this->useTemporaryListConfig($list);

        $run = $this->runLocalInstallChoosingDashboardGroups(['users']);

        $this->assertSame(Command::FAILURE, $run['exitCode']);
        $this->assertSame(['dashboard groups prompt'], $run['events']);
        $this->assertSame($list, file_get_contents($listPath));
        $this->assertStringContainsString("The Dashboard Group [shop] could not be updated in config/eraCms/admin/list.php: set 'hidden' => true on its declaration by hand", $run['output']);
        $this->assertStringContainsString('Installation incomplete. Resolve the error, then retry with [php artisan eracms:configure-dashboard-groups].', $run['output']);
        $this->assertStringContainsString('Then run, in order: [php artisan eracms:create-admin], [php artisan eracms:configure-admin-path], [php artisan eracms:configure-cors-origins], [php artisan doctor].', $run['output']);
    }

    /**
     * @return array<string, array{environment: string, interactive: bool}>
     */
    public static function dashboardGroupsPromptSkippedProvider(): array
    {
        return [
            'non-interactive local run' => ['environment' => 'local', 'interactive' => false],
            'interactive run outside local' => ['environment' => 'testing', 'interactive' => true],
        ];
    }

    #[Test]
    #[DataProvider('dashboardGroupsPromptSkippedProvider')]
    public function guided_install_skips_the_dashboard_groups_prompt_and_still_runs_doctor(string $environment, bool $interactive): void
    {
        $fixture = (string) file_get_contents(base_path('tests/Fixtures/Admin/list.php'));
        $listPath = $this->useTemporaryListConfig($fixture);

        $run = $this->runLocalInstallChoosingDashboardGroups(['users'], $interactive, $environment);

        $this->assertSame(Command::SUCCESS, $run['exitCode']);
        $this->assertNull($run['choices']);
        $this->assertSame(['create admin', 'doctor'], $run['events']);
        $this->assertSame($fixture, file_get_contents($listPath));
    }

    #[Test]
    public function create_admin_rolls_back_when_the_su_role_cannot_be_attached(): void
    {
        $this->suRole();
        Schema::drop('adminuser_role');

        try {
            $this->artisan('eracms:create-admin')
                ->expectsQuestion('First name', 'Marco')
                ->expectsQuestion('Last name', 'Asperti')
                ->expectsQuestion('First Administrator email', 'boss@example.com')
                ->expectsQuestion('First Administrator password', 'StrongPass@2026')
                ->expectsQuestion('Confirm password', 'StrongPass@2026')
                ->run();

            $this->fail('The missing role assignment table should prevent administrator creation.');
        } catch (QueryException) {
            $this->assertFalse(AdminUser::query()->exists());
        }
    }

    #[Test]
    public function set_admin_path_writes_the_value_to_the_env_file(): void
    {
        $envPath = $this->useTemporaryEnvironmentFile("APP_NAME=eraCms\n");
        URL::forceRootUrl('http://localhost');

        $this->artisan('eracms:configure-admin-path')
            ->expectsOutputToContain('Current Admin Path')
            ->expectsQuestion('Admin Path', 'secret-door')
            ->expectsConfirmation('Save this Admin Path?', 'yes')
            ->expectsOutputToContain('Administration address: http://localhost/secret-door')
            ->assertExitCode(0);

        $this->assertStringContainsString('ERACMS_ADMIN_PATH=secret-door', file_get_contents($envPath));
    }

    #[Test]
    public function set_admin_path_rejects_an_invalid_slug(): void
    {
        $this->artisan('eracms:configure-admin-path')
            ->expectsQuestion('Admin Path', 'Not A Slug!')
            ->assertExitCode(1);
    }

    #[Test]
    public function configure_admin_path_rejects_a_path_shorter_than_eight_characters(): void
    {
        $this->artisan('eracms:configure-admin-path')
            ->expectsQuestion('Admin Path', 'admin')
            ->expectsOutputToContain('at least 8 characters')
            ->assertExitCode(1);
    }

    #[Test]
    public function configure_admin_path_is_blocked_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('eracms:configure-admin-path')
            ->expectsOutputToContain('cannot run in a production environment')
            ->assertExitCode(1);
    }

    #[Test]
    public function configure_admin_path_uses_a_random_suggestion_when_it_is_accepted(): void
    {
        $envPath = $this->useTemporaryEnvironmentFile("APP_NAME=eraCms\n");
        Str::createRandomStringsUsing(fn (): string => 'a7k9m2xq');

        $this->artisan('eracms:configure-admin-path')
            ->expectsOutputToContain('Current Admin Path')
            ->expectsQuestion('Admin Path', null)
            ->expectsConfirmation('Save this Admin Path?', 'yes')
            ->assertExitCode(0);

        $this->assertStringContainsString('ERACMS_ADMIN_PATH=admin-a7k9m2xq', file_get_contents($envPath));
    }

    #[Test]
    public function configure_admin_path_fails_without_modifying_configuration_when_the_env_file_is_missing(): void
    {
        $this->useTemporaryEnvironmentFile();

        $this->artisan('eracms:configure-admin-path')
            ->expectsOutputToContain('Current Admin Path')
            ->expectsQuestion('Admin Path', 'secret-door')
            ->expectsConfirmation('Save this Admin Path?', 'yes')
            ->expectsOutputToContain('environment file')
            ->assertExitCode(1);

        $this->assertSame('admin-era', config('eraCms.admin.option.path'));
    }

    #[Test]
    public function configure_admin_path_fails_when_the_configuration_cache_cannot_be_cleared(): void
    {
        $this->useTemporaryEnvironmentFile("APP_NAME=eraCms\n");
        $this->registerInstallerStep('config:clear', 'configuration cache failed', Command::FAILURE);

        $this->artisan('eracms:configure-admin-path')
            ->expectsQuestion('Admin Path', 'private-admin')
            ->expectsConfirmation('Save this Admin Path?', 'yes')
            ->expectsOutputToContain('configuration cache failed')
            ->expectsOutputToContain('could not be cleared')
            ->assertExitCode(1);
    }

    #[Test]
    public function configure_admin_path_replaces_the_existing_value_and_preserves_other_environment_values(): void
    {
        $envPath = $this->useTemporaryEnvironmentFile("APP_NAME=eraCms\nERACMS_ADMIN_PATH=old-admin\nAPP_DEBUG=false\n");

        $this->artisan('eracms:configure-admin-path')
            ->expectsQuestion('Admin Path', 'private-admin')
            ->expectsConfirmation('Save this Admin Path?', 'yes')
            ->assertExitCode(0);

        $this->assertSame(
            "APP_NAME=eraCms\nERACMS_ADMIN_PATH=private-admin\nAPP_DEBUG=false\n",
            file_get_contents($envPath),
        );
        $this->assertSame('private-admin', config('eraCms.admin.option.path'));
    }

    #[Test]
    public function configure_admin_path_leaves_the_current_value_unchanged_when_cancelled(): void
    {
        $originalContents = "ERACMS_ADMIN_PATH=old-admin\n";
        $envPath = $this->useTemporaryEnvironmentFile($originalContents);

        $this->artisan('eracms:configure-admin-path')
            ->expectsQuestion('Admin Path', 'private-admin')
            ->expectsConfirmation('Save this Admin Path?', 'no')
            ->assertExitCode(1);

        $this->assertSame($originalContents, file_get_contents($envPath));
    }

    #[Test]
    public function guided_install_configures_the_password_minimum_before_creating_the_administrator(): void
    {
        $this->registerInstallerStep('eracms:seed', 'database step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-password-min-length', 'password step failed', Command::FAILURE);
        $this->registerInstallerStep('eracms:create-admin', 'administrator step must not run', Command::SUCCESS);
        Schema::shouldReceive('getTables')->once()->andReturn([]);

        $this->artisan('eracms:install')
            ->expectsOutputToContain('database step complete')
            ->expectsOutputToContain('password step failed')
            ->doesntExpectOutputToContain('administrator step must not run')
            ->expectsOutputToContain('php artisan eracms:configure-password-min-length')
            ->assertExitCode(1);
    }

    #[Test]
    public function configure_password_min_length_writes_the_default_when_it_is_accepted(): void
    {
        $envPath = $this->useTemporaryEnvironmentFile("APP_NAME=eraCms\n");

        $this->artisan('eracms:configure-password-min-length')
            ->expectsQuestion('Minimum password length', null)
            ->expectsConfirmation('Save this minimum password length?', 'yes')
            ->assertExitCode(0);

        $this->assertStringContainsString('ERACMS_PASSWORD_MIN_LENGTH=8', file_get_contents($envPath));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function rejectedMinimumPasswordLengthProvider(): array
    {
        return [
            'below the floor' => ['6'],
            'zero' => ['0'],
            'negative' => ['-12'],
            'not a number' => ['eight'],
            'partially numeric' => ['12abc'],
            'decimal' => ['12.9'],
        ];
    }

    #[Test]
    #[DataProvider('rejectedMinimumPasswordLengthProvider')]
    public function configure_password_min_length_refuses_a_value_the_policy_would_ignore(string $answer): void
    {
        $envPath = $this->useTemporaryEnvironmentFile("APP_NAME=eraCms\n");

        $this->artisan('eracms:configure-password-min-length')
            ->expectsQuestion('Minimum password length', $answer)
            ->expectsOutputToContain('at least '.PasswordRules::MIN_LENGTH_FLOOR.' characters')
            ->assertExitCode(1);

        $this->assertStringNotContainsString('ERACMS_PASSWORD_MIN_LENGTH', file_get_contents($envPath));
        $this->assertSame(PasswordRules::MIN_LENGTH_FLOOR, PasswordRules::minLength());
    }

    #[Test]
    public function configure_password_min_length_keeps_the_installation_going_when_cancelled(): void
    {
        $originalContents = "ERACMS_PASSWORD_MIN_LENGTH=8\n";
        $envPath = $this->useTemporaryEnvironmentFile($originalContents);

        $this->artisan('eracms:configure-password-min-length')
            ->expectsQuestion('Minimum password length', '12')
            ->expectsConfirmation('Save this minimum password length?', 'no')
            ->expectsOutputToContain('was not changed')
            ->assertExitCode(0);

        $this->assertSame($originalContents, file_get_contents($envPath));
        $this->assertSame(8, PasswordRules::minLength());
    }

    #[Test]
    public function configure_password_min_length_is_blocked_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('eracms:configure-password-min-length')
            ->expectsOutputToContain('cannot run in a production environment')
            ->assertExitCode(1);
    }

    #[Test]
    public function the_first_administrator_honours_the_configured_minimum_password_length(): void
    {
        $this->suRole();
        $envPath = $this->useTemporaryEnvironmentFile("APP_NAME=eraCms\n");

        $this->artisan('eracms:configure-password-min-length')
            ->expectsOutputToContain('Current minimum password length: 8')
            ->expectsQuestion('Minimum password length', '16')
            ->expectsConfirmation('Save this minimum password length?', 'yes')
            ->expectsOutputToContain('at least 16 characters')
            ->assertExitCode(0);

        $this->assertSame('16', Dotenv::parse((string) file_get_contents($envPath))['ERACMS_PASSWORD_MIN_LENGTH'] ?? null);
        $this->assertSame(16, PasswordRules::minLength());

        $this->artisan('eracms:create-admin')
            ->expectsQuestion('First name', 'Marco')
            ->expectsQuestion('Last name', 'Asperti')
            ->expectsQuestion('First Administrator email', 'boss@example.com')
            ->expectsQuestion('First Administrator password', 'Strong@Pass1')
            ->expectsQuestion('Confirm password', 'Strong@Pass1')
            ->assertExitCode(1);

        $this->assertFalse(AdminUser::query()->exists());

        $this->artisan('eracms:create-admin')
            ->expectsQuestion('First name', 'Marco')
            ->expectsQuestion('Last name', 'Asperti')
            ->expectsQuestion('First Administrator email', 'boss@example.com')
            ->expectsQuestion('First Administrator password', 'Strong@Password1')
            ->expectsQuestion('Confirm password', 'Strong@Password1')
            ->assertExitCode(0);

        $this->assertTrue(AdminUser::where('email', 'boss@example.com')->exists());
    }

    #[Test]
    public function configure_cors_origins_writes_the_origins_to_the_env_file(): void
    {
        $envPath = $this->useTemporaryEnvironmentFile("APP_NAME=eraCms\nCORS_ALLOWED_ORIGINS=\n");
        $origins = ['https://shop.example.com', 'http://localhost:5173'];

        $this->artisan('eracms:configure-cors-origins')
            ->expectsOutputToContain('Current CORS origins: none')
            ->expectsQuestion('CORS origins, comma-separated (empty for none)', ' '.implode(', ', $origins).' ')
            ->expectsConfirmation('Save these CORS origins?', 'yes')
            ->assertExitCode(0);

        $this->assertSame(
            "APP_NAME=eraCms\nCORS_ALLOWED_ORIGINS=".implode(',', $origins)."\n",
            file_get_contents($envPath),
        );
        $this->assertSame($origins, config('cors.allowed_origins'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function rejectedCorsOriginProvider(): array
    {
        return [
            'wildcard' => ['*'],
            'missing scheme' => ['shop.example.com'],
            'with a path' => ['https://shop.example.com/api'],
            'trailing slash' => ['https://shop.example.com/'],
            'one bad origin in the list' => ['https://shop.example.com,ftp://files.example.com'],
        ];
    }

    #[Test]
    #[DataProvider('rejectedCorsOriginProvider')]
    public function configure_cors_origins_refuses_a_value_that_is_not_scheme_host_port(string $answer): void
    {
        $originalContents = "CORS_ALLOWED_ORIGINS=\n";
        $envPath = $this->useTemporaryEnvironmentFile($originalContents);

        $this->artisan('eracms:configure-cors-origins')
            ->expectsQuestion('CORS origins, comma-separated (empty for none)', $answer)
            ->expectsOutputToContain('Use scheme://host[:port]')
            ->assertExitCode(1);

        $this->assertSame($originalContents, file_get_contents($envPath));
    }

    #[Test]
    public function configure_cors_origins_keeps_the_installation_going_when_cancelled(): void
    {
        $originalContents = "CORS_ALLOWED_ORIGINS=\n";
        $envPath = $this->useTemporaryEnvironmentFile($originalContents);

        $this->artisan('eracms:configure-cors-origins')
            ->expectsQuestion('CORS origins, comma-separated (empty for none)', 'https://shop.example.com')
            ->expectsConfirmation('Save these CORS origins?', 'no')
            ->expectsOutputToContain('were not changed')
            ->assertExitCode(0);

        $this->assertSame($originalContents, file_get_contents($envPath));
        $this->assertSame([], config('cors.allowed_origins'));
    }

    #[Test]
    public function configure_cors_origins_is_blocked_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('eracms:configure-cors-origins')
            ->expectsOutputToContain('cannot run in a production environment')
            ->assertExitCode(1);
    }

    #[Test]
    public function guided_install_creates_the_env_file_from_the_template_on_a_fresh_clone(): void
    {
        $this->undeclareEnvironment('APP_ENV', 'APP_KEY', 'DB_CONNECTION', 'DB_HOST');
        $this->app['env'] = 'production';
        $envPath = $this->useTemporaryEnvironmentDirectory("APP_ENV=local\nAPP_KEY=\nDB_CONNECTION=mysql\nDB_HOST=template-host\n");
        $verifier = $this->fakeConnectionVerifier([DatabaseConnectionVerifier::CONNECTED]);
        $this->registerInstallerStepsAfterTheDatabaseConfiguration();
        Schema::shouldReceive('getTables')->once()->andReturn([]);

        $this->artisan('eracms:install', ['--no-interaction' => true])
            ->expectsOutputToContain('.env created from .env.example')
            ->expectsOutputToContain('eraCms installed successfully.')
            ->assertExitCode(0);

        $this->assertFileExists($envPath);
        $this->assertMatchesRegularExpression('/^APP_KEY=base64:\S+$/m', (string) file_get_contents($envPath));
        $this->assertSame('local', $this->app->environment());
        $this->assertSame('template-host', config('database.connections.mysql.host'));
        $this->assertSame('template-host', $verifier->verified[0]['host']);
    }

    /**
     * @return array<string, array{declaration: string}>
     */
    public static function productionTemplateProvider(): array
    {
        return [
            'unquoted' => ['declaration' => 'APP_ENV=production'],
            'quotes Laravel strips' => ['declaration' => "APP_ENV='\"production\"'"],
        ];
    }

    #[Test]
    #[DataProvider('productionTemplateProvider')]
    public function guided_install_does_not_create_the_env_file_from_a_production_template(string $declaration): void
    {
        $this->undeclareEnvironment('APP_ENV');
        $this->app['env'] = 'production';
        $envPath = $this->useTemporaryEnvironmentDirectory($declaration."\nAPP_KEY=\n");
        $verifier = $this->fakeConnectionVerifier([DatabaseConnectionVerifier::CONNECTED]);

        $this->artisan('eracms:install')
            ->expectsOutputToContain('production APP_ENV')
            ->assertExitCode(1);

        $this->assertFileDoesNotExist($envPath);
        $this->assertSame([], $verifier->verified);
    }

    #[Test]
    public function guided_install_is_blocked_by_a_declared_production_environment_even_with_force_and_a_local_env_option(): void
    {
        $this->declareEnvironment('APP_ENV', 'production');
        $this->app['env'] = 'local';
        $envPath = $this->useTemporaryEnvironmentDirectory("APP_ENV=local\nAPP_KEY=\n");
        $verifier = $this->fakeConnectionVerifier([DatabaseConnectionVerifier::CONNECTED]);

        $this->artisan('eracms:install', ['--force' => true])
            ->expectsOutputToContain('cannot run in a production environment')
            ->assertExitCode(1);

        $this->assertFileDoesNotExist($envPath);
        $this->assertSame([], $verifier->verified);
    }

    #[Test]
    public function guided_install_refuses_a_configured_database_that_already_has_tables(): void
    {
        $envPath = $this->useTemporaryEnvironmentDirectory("APP_ENV=local\nAPP_KEY=\nDB_HOST=127.0.0.1\n");
        $this->fakeConnectionVerifier([DatabaseConnectionVerifier::FAILED, DatabaseConnectionVerifier::CONNECTED]);
        $this->registerInstallerStep('eracms:seed', 'database step must not run', Command::SUCCESS);
        Schema::shouldReceive('getTables')->once()->andReturn([['name' => 'users']]);

        $this->answerDatabaseParameters($this->artisan('eracms:install'))
            ->expectsOutputToContain('already installed')
            ->doesntExpectOutputToContain('database step must not run')
            ->assertExitCode(1);

        $this->assertSame(self::DATABASE_PROMPT_ANSWERS['host']['answer'], Dotenv::parse((string) file_get_contents($envPath))['DB_HOST']);
    }

    #[Test]
    public function guided_install_stops_before_the_seed_when_the_table_check_fails(): void
    {
        $existingContents = "APP_KEY=\nDB_HOST=existing-host\n";
        $envPath = $this->useTemporaryEnvironmentFile($existingContents);
        $this->registerInstallerStep('eracms:configure-database', 'unexpected database setup', Command::FAILURE);
        $this->registerInstallerStep('eracms:seed', 'database step must not run', Command::SUCCESS);
        Schema::shouldReceive('getTables')->once()->andThrow(new RuntimeException('table listing failed'));

        $this->artisan('eracms:install')
            ->expectsOutputToContain('could not be read')
            ->doesntExpectOutputToContain('database step must not run')
            ->assertExitCode(1);

        $this->assertSame($existingContents, file_get_contents($envPath));
    }

    #[Test]
    public function guided_install_force_refuses_an_unreachable_database_without_reconfiguring_it(): void
    {
        $existingContents = "DB_CONNECTION=missing_connection\nAPP_KEY=\n";
        $envPath = $this->useTemporaryEnvironmentFile($existingContents);
        config()->set('database.default', 'missing_connection');
        $this->registerInstallerStep('eracms:configure-database', 'unexpected database setup', Command::FAILURE);
        $this->registerInstallerStep('eracms:seed', 'unexpected seed', Command::SUCCESS);

        $this->artisan('eracms:install', ['--force' => true])
            ->expectsOutputToContain('Check the connection in .env')
            ->doesntExpectOutputToContain('unexpected seed')
            ->assertExitCode(1);

        $this->assertSame($existingContents, file_get_contents($envPath));
    }

    #[Test]
    public function guided_install_stops_without_reading_tables_when_the_database_configuration_fails(): void
    {
        $this->useTemporaryEnvironmentDirectory("APP_ENV=local\nAPP_KEY=\n");
        $this->registerInstallerStep('eracms:configure-database', 'database configuration failed', Command::FAILURE);
        $this->registerInstallerStep('eracms:seed', 'database step must not run', Command::SUCCESS);
        Schema::shouldReceive('getTables')->never();

        $this->artisan('eracms:install')
            ->expectsOutputToContain('database configuration failed')
            ->expectsOutputToContain('retry with [php artisan eracms:configure-database]')
            ->doesntExpectOutputToContain('database step must not run')
            ->assertExitCode(1);
    }

    /**
     * @return array<string, array{command: string, options: array<string, bool|string>, declaration: string}>
     */
    public static function productionDeclaredInTheBaseEnvironmentFileProvider(): array
    {
        $commands = [
            'guided install with --force' => ['command' => 'eracms:install', 'options' => ['--force' => true, '--env' => 'local']],
            'database step' => ['command' => 'eracms:configure-database', 'options' => ['--env' => 'local']],
        ];
        $declarations = [
            'unquoted' => 'APP_ENV=production',
            'quotes Laravel strips' => "APP_ENV='\"production\"'",
        ];
        $cases = [];

        foreach ($commands as $commandName => $command) {
            foreach ($declarations as $declarationName => $declaration) {
                $cases["{$commandName}, {$declarationName}"] = [...$command, 'declaration' => $declaration];
            }
        }

        return $cases;
    }

    /**
     * @param  array<string, bool|string>  $options
     */
    #[Test]
    #[DataProvider('productionDeclaredInTheBaseEnvironmentFileProvider')]
    public function a_production_base_env_file_blocks_the_installer_when_another_env_file_is_loaded(string $command, array $options, string $declaration): void
    {
        $this->useEnvironmentFiles(['.env' => $declaration."\n", '.env.local' => "APP_ENV=local\n"], loaded: '.env.local');
        $this->app['env'] = 'local';
        $verifier = $this->fakeConnectionVerifier([DatabaseConnectionVerifier::FAILED]);

        $this->artisan($command, $options)
            ->expectsOutputToContain('cannot run in a production environment')
            ->assertExitCode(1);

        $this->assertSame([], $verifier->verified);
    }

    /**
     * @return array<string, array{code: int, driverMessage: string, message: string}>
     */
    public static function connectionFailureProvider(): array
    {
        return [
            'access denied' => [
                'code' => 1045,
                'driverMessage' => "SQLSTATE[HY000] [1045] Access denied for user 'era-user'@'localhost' (using password: YES)",
                'message' => 'Access denied: the server rejected the username or password.',
            ],
            'server unreachable' => [
                'code' => 2002,
                'driverMessage' => 'SQLSTATE[HY000] [2002] Connection refused for era-user with password 0',
                'message' => 'The database server could not be reached: check the host, the port and that MySQL is running.',
            ],
            'any other error' => [
                'code' => 1227,
                'driverMessage' => 'SQLSTATE[HY000] [1227] era-user needs the SUPER privilege, password 0',
                'message' => 'The database server refused the request with error 1227.',
            ],
        ];
    }

    #[Test]
    #[DataProvider('connectionFailureProvider')]
    public function the_connection_verifier_never_repeats_the_driver_message(int $code, string $driverMessage, string $message): void
    {
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getPdo')->andThrow(new PDOException($driverMessage, $code));
        $connection->shouldReceive('getSchemaBuilder')->andThrow(new PDOException($driverMessage, $code));
        $connection->shouldReceive('disconnect');
        $connections = Mockery::mock(ConnectionFactory::class);
        $connections->shouldReceive('make')->andReturn($connection);
        $verifier = new DatabaseConnectionVerifier($connections);
        $parameters = ['driver' => 'mysql', 'host' => 'localhost', 'database' => 'eracms', 'username' => 'era-user', 'password' => '0'];

        $this->assertSame(['status' => DatabaseConnectionVerifier::FAILED, 'message' => $message], $verifier->verify($parameters));
        $this->assertSame($message, $verifier->createDatabase($parameters));
    }

    #[Test]
    public function database_creation_reports_the_mysql_error_of_a_failed_query_rather_than_its_sqlstate(): void
    {
        $refusal = new PDOException("SQLSTATE[42000]: Syntax error or access violation: 1044 Access denied for user 'era-user'@'%' to database 'eracms'");
        $refusal->errorInfo = ['42000', 1044, "Access denied for user 'era-user'@'%' to database 'eracms'"];
        $schema = Mockery::mock(Builder::class);
        $schema->shouldReceive('createDatabase')->andThrow(new QueryException('eracms_connection_check', 'create database `eracms`', [], $refusal));
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getSchemaBuilder')->andReturn($schema);
        $connection->shouldReceive('disconnect');
        $connections = Mockery::mock(ConnectionFactory::class);
        $connections->shouldReceive('make')->andReturn($connection);
        $verifier = new DatabaseConnectionVerifier($connections);

        $this->assertSame(
            'Access denied: the user has no privileges on this database.',
            $verifier->createDatabase(['driver' => 'mysql', 'host' => 'localhost', 'database' => 'eracms', 'username' => 'era-user', 'password' => '0']),
        );
    }

    private function useTemporaryEnvironmentFile(?string $contents = null): string
    {
        $environmentDirectory = sys_get_temp_dir();
        $environmentFile = 'eracms_test_'.uniqid().'.env';
        $environmentPath = $environmentDirectory.'/'.$environmentFile;

        if ($contents !== null) {
            $this->assertNotFalse(file_put_contents($environmentPath, $contents));
        }

        $this->temporaryEnvironmentFiles[] = $environmentPath;
        $this->app->useEnvironmentPath($environmentDirectory);
        $this->app->loadEnvironmentFrom($environmentFile);

        return $environmentPath;
    }

    /**
     * An empty directory holding the template, so .env is missing as on a fresh clone.
     */
    private function useTemporaryEnvironmentDirectory(string $template): string
    {
        $directory = sys_get_temp_dir().'/eracms_install_'.uniqid();
        $this->assertTrue(mkdir($directory));
        $this->assertNotFalse(file_put_contents($directory.'/.env.example', $template));

        $this->temporaryDirectories[] = $directory;
        $this->temporaryEnvironmentFiles[] = $directory.'/.env.example';
        $this->temporaryEnvironmentFiles[] = $directory.'/.env';
        $this->app->useEnvironmentPath($directory);
        $this->app->loadEnvironmentFrom('.env');

        return $directory.'/.env';
    }

    /**
     * @param  array<string, string>  $files
     */
    private function useEnvironmentFiles(array $files, string $loaded): void
    {
        $directory = sys_get_temp_dir().'/eracms_install_'.uniqid();
        $this->assertTrue(mkdir($directory));
        $this->temporaryDirectories[] = $directory;

        foreach ($files as $name => $contents) {
            $this->assertNotFalse(file_put_contents($directory.'/'.$name, $contents));
            $this->temporaryEnvironmentFiles[] = $directory.'/'.$name;
        }

        $this->app->useEnvironmentPath($directory);
        $this->app->loadEnvironmentFrom($loaded);
    }

    private function declareEnvironment(string $key, string $value): void
    {
        $this->snapshotDeclaredEnvironment();
        $_SERVER[$key] = $_ENV[$key] = $value;
        putenv("{$key}={$value}");
    }

    private function undeclareEnvironment(string ...$keys): void
    {
        $this->snapshotDeclaredEnvironment();

        foreach ($keys as $key) {
            unset($_SERVER[$key], $_ENV[$key]);
            putenv($key);
        }
    }

    private function snapshotDeclaredEnvironment(): void
    {
        $this->declaredEnvironmentSnapshot ??= ['server' => $_SERVER, 'env' => $_ENV, 'putenv' => getenv()];
    }

    /**
     * Also drops what the installer loaded from a temporary .env, so it cannot leak into later tests.
     */
    private function restoreDeclaredEnvironment(): void
    {
        if ($this->declaredEnvironmentSnapshot === null) {
            return;
        }

        foreach (array_keys(getenv()) as $key) {
            if (! array_key_exists($key, $this->declaredEnvironmentSnapshot['putenv'])) {
                putenv($key);
            }
        }

        foreach ($this->declaredEnvironmentSnapshot['putenv'] as $key => $value) {
            putenv("{$key}={$value}");
        }

        $_SERVER = $this->declaredEnvironmentSnapshot['server'];
        $_ENV = $this->declaredEnvironmentSnapshot['env'];
        $this->declaredEnvironmentSnapshot = null;

        // A fresh repository forgets which variables it loaded, otherwise the next boot lets .env override them.
        Env::enablePutenv();
    }

    /**
     * @param  list<string>  $statuses
     */
    private function fakeConnectionVerifier(array $statuses, ?string $creationError = null): object
    {
        $verifier = new class($statuses, $creationError) extends DatabaseConnectionVerifier
        {
            /** @var list<array<string, mixed>> */
            public array $verified = [];

            /** @var list<string> */
            public array $createdDatabases = [];

            /**
             * @param  list<string>  $statuses
             */
            public function __construct(private array $statuses, private readonly ?string $creationError) {}

            public function verify(array $configuration): array
            {
                $this->verified[] = $configuration;
                $status = array_shift($this->statuses) ?? self::FAILED;

                return ['status' => $status, 'message' => $status === self::CONNECTED ? '' : 'Connection refused by the test server'];
            }

            public function createDatabase(array $configuration): ?string
            {
                if ($this->creationError === null) {
                    $this->createdDatabases[] = (string) $configuration['database'];
                }

                return $this->creationError;
            }
        };

        $this->app->instance(DatabaseConnectionVerifier::class, $verifier);

        return $verifier;
    }

    private function answerDatabaseParameters(PendingCommand $command, ?string $password = null): PendingCommand
    {
        $answers = self::DATABASE_PROMPT_ANSWERS;
        $answers['password']['answer'] = $password ?? $answers['password']['answer'];

        foreach ($answers as ['prompt' => $prompt, 'answer' => $answer]) {
            $command->expectsQuestion($prompt, $answer);
        }

        return $command;
    }

    /**
     * A config directory holding only eraCms/admin/list.php, so the installer edits a copy.
     */
    private function useTemporaryListConfig(string $contents): string
    {
        $configDirectory = sys_get_temp_dir().'/eracms_config_'.uniqid();
        $this->assertTrue(mkdir($configDirectory.'/eraCms/admin', recursive: true));
        $listPath = $configDirectory.'/eraCms/admin/list.php';
        $this->assertNotFalse(file_put_contents($listPath, $contents));

        $this->temporaryEnvironmentFiles[] = $listPath;
        array_push($this->temporaryDirectories, $configDirectory.'/eraCms/admin', $configDirectory.'/eraCms', $configDirectory);
        $this->app->useConfigPath($configDirectory);

        return $listPath;
    }

    /** @return array<string, string> */
    private function expectedDashboardGroupChoices(string $listPath): array
    {
        $list = require $listPath;
        $groups = $list['groups'];
        unset($groups['cms'], $groups['media'], $groups['admincms']);

        return [
            ...array_map(static fn (array $group): string => __($group['label']), $groups),
            'projects' => 'Projects/Portfolio',
            'products' => 'Products',
            'api_docs' => 'API documentation',
        ];
    }

    /**
     * Runs an install with every step stubbed, answering the Dashboard Groups prompt with the given
     * codes, or with Enter when null. Doctor records list.php as it finds it.
     *
     * A forced reinstall switches the environment only once the last step before the prompt has
     * started: under `testing` each command configures Prompts to fall back to the question this
     * output answers, while under `local` that depends on whether STDIN is a terminal. A first
     * installation starts without .env, so the environment turns local when the installer creates
     * it from a local template, the steps run under `local` and the last one before the prompt forces the fallback
     * itself; list.php switches to the copy only after the configuration reload that follows.
     * The fallback then adds its own `None` choice.
     *
     * @param  list<string>|null  $visibleGroups
     * @return array{exitCode: int, choices: array<string, string>|null, default: string|null, events: list<string>, listAtDoctor: string|null, output: string}
     */
    private function runLocalInstallChoosingDashboardGroups(?array $visibleGroups, bool $interactive = true, string $environment = 'local', bool $firstInstallation = false): array
    {
        $events = new ArrayObject;
        $listAtDoctor = null;

        if ($firstInstallation) {
            $configDirectory = $this->app->configPath();
            $this->app->useConfigPath(base_path('config'));
            $this->undeclareEnvironment('APP_ENV');
            $this->app['env'] = 'production';
            $this->useTemporaryEnvironmentDirectory("APP_ENV=local\nAPP_KEY=base64:".base64_encode(str_repeat('k', 32))."\n");
            $this->registerInstallerStep('eracms:configure-database', 'database configuration complete', Command::SUCCESS, function () use ($configDirectory): void {
                $this->app->useConfigPath($configDirectory);
            });
            Schema::shouldReceive('getTables')->once()->andReturn([]);
        }

        $this->registerForceAwareSeedStep();
        $this->registerInstallerStep('eracms:configure-password-min-length', 'password step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure', 'features step complete', Command::SUCCESS, function () use ($environment, $firstInstallation): void {
            if ($firstInstallation) {
                Prompt::fallbackWhen(true);
            } else {
                $this->app['env'] = $environment;
            }
        });
        $this->registerInstallerStep('eracms:create-admin', 'administrator step complete', Command::SUCCESS, function () use ($events): void {
            $events[] = 'create admin';
        });
        $this->registerInstallerStep('eracms:configure-admin-path', 'path step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-cors-origins', 'cors step complete', Command::SUCCESS);
        $this->registerInstallerStep('doctor', 'doctor diagnostic report', Command::SUCCESS, function () use ($events, &$listAtDoctor): void {
            $events[] = 'doctor';
            $listAtDoctor = (string) file_get_contents(config_path('eraCms/admin/list.php'));
        });

        $buffer = new BufferedOutput;
        $output = new class(new ArrayInput([]), $buffer) extends OutputStyle
        {
            public ?string $answer = null;

            public ?ChoiceQuestion $question = null;

            public ArrayObject $events;

            public function askQuestion(Question $question): mixed
            {
                $this->question = $question instanceof ChoiceQuestion ? $question : null;
                $this->events[] = 'dashboard groups prompt';

                return ($question->getValidator())($this->answer ?? $question->getDefault());
            }
        };
        $output->answer = $visibleGroups === null ? null : implode(',', $visibleGroups);
        $output->events = $events;

        $input = new ArrayInput($firstInstallation ? [] : ['--force' => true]);
        $input->setInteractive($interactive);

        /** @var ConsoleKernel $kernel */
        $kernel = $this->app->make(ConsoleKernelContract::class);
        $exitCode = $kernel->all()['eracms:install']->run($input, $output);

        return [
            'exitCode' => $exitCode,
            'choices' => $output->question === null ? null : array_diff_key($output->question->getChoices(), ['' => 'None']),
            'default' => $output->question?->getDefault(),
            'events' => $events->getArrayCopy(),
            'listAtDoctor' => $listAtDoctor,
            'output' => $buffer->fetch(),
        ];
    }

    private function registerInstallerStepsAfterTheDatabaseConfiguration(): void
    {
        $this->registerInstallerStep('eracms:seed', 'database step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-password-min-length', 'password step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure', 'features step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:create-admin', 'administrator step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-admin-path', 'path step complete', Command::SUCCESS);
        $this->registerInstallerStep('eracms:configure-cors-origins', 'cors step complete', Command::SUCCESS);
        $this->registerInstallerStep('doctor', 'doctor diagnostic report', Command::SUCCESS);
    }

    private function registerInstallerStep(string $signature, string $output, int $exitCode, ?Closure $onRun = null): void
    {
        $command = new class($signature, $output, $exitCode, $onRun) extends Command
        {
            public function __construct(
                string $signature,
                private readonly string $stepOutput,
                private readonly int $exitCode,
                private readonly ?Closure $onRun,
            ) {
                $this->signature = $signature;

                parent::__construct();
            }

            public function handle(): int
            {
                ($this->onRun)?->__invoke();
                $this->line($this->stepOutput);

                return $this->exitCode;
            }
        };

        /** @var ConsoleKernel $kernel */
        $kernel = $this->app->make(ConsoleKernelContract::class);
        $kernel->registerCommand($command);
    }

    private function registerForceAwareSeedStep(): void
    {
        $command = new class extends Command
        {
            protected $signature = 'eracms:seed {--force}';

            public function handle(): int
            {
                $this->line($this->option('force') ? 'forced database step complete' : 'database step complete');

                return self::SUCCESS;
            }
        };

        /** @var ConsoleKernel $kernel */
        $kernel = $this->app->make(ConsoleKernelContract::class);
        $kernel->registerCommand($command);
    }
}
