<?php

namespace Tests\Feature\Console;

use App\Models\AdminUser;
use App\Models\Example;
use App\Providers\DemoServiceProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EraDemoResetTest extends TestCase
{
    private ?string $sandbox = null;

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        if ($this->sandbox !== null) {
            File::deleteDirectory($this->sandbox);
        }
        parent::tearDown();
    }

    #[Test]
    public function reset_refuses_the_work_environment_without_touching_files(): void
    {
        $this->artisan('eracms:demo-reset')->assertFailed();
    }

    #[Test]
    public function reset_restores_mutated_deleted_data_and_files_without_touching_work_sentinels(): void
    {
        $this->configureSandbox();
        File::ensureDirectoryExists($this->sandbox.'/public/media');
        File::put($this->sandbox.'/public/media/work-sentinel', 'keep');
        File::put($this->sandbox.'/work.sqlite', 'keep');
        $this->artisan('eracms:demo-reset')->assertSuccessful();
        $before = $this->snapshot();
        $image = Storage::disk('images')->get('examples/demo.png');
        DB::table('examples')->where('id', 1)->update(['sort' => 999]);
        DB::table('examples')->where('id', 2)->delete();
        Storage::disk('images')->put('examples/demo.png', 'changed');
        Storage::disk('media')->put('docs/new-upload.pdf', 'new');
        File::put(config('session.files').'/old-session', 'old');

        $this->artisan('eracms:demo-reset')->assertSuccessful();

        $this->assertSame($before, $this->snapshot());
        $this->assertSame($image, Storage::disk('images')->get('examples/demo.png'));
        Storage::disk('media')->assertMissing('docs/new-upload.pdf');
        $this->assertFileDoesNotExist(config('session.files').'/old-session');
        $this->assertSame('keep', File::get($this->sandbox.'/public/media/work-sentinel'));
        $this->assertSame('keep', File::get($this->sandbox.'/work.sqlite'));
    }

    #[Test]
    #[TestWith([null])]
    #[TestWith(['not-a-bcrypt-hash'])]
    public function reset_refuses_missing_or_invalid_password_hashes_before_destroying_database_or_media(?string $hash): void
    {
        $this->configureSandbox();
        $this->artisan('eracms:demo-reset')->assertSuccessful();
        DB::table('examples')->where('id', 1)->update(['sort' => 999]);
        Storage::disk('media')->put('docs/sentinel.txt', 'keep');
        $databaseHash = hash_file('sha256', $this->sandbox.'/storage/demo/demo.sqlite');
        config(['eraCms.demo.password_hash' => $hash]);

        $this->artisan('eracms:demo-reset')
            ->expectsOutput('Set DEMO_PASSWORD_HASH to a bcrypt hash in .env.demo before resetting.')
            ->assertFailed();

        $this->assertSame($databaseHash, hash_file('sha256', $this->sandbox.'/storage/demo/demo.sqlite'));
        $this->assertSame(999, DB::table('examples')->where('id', 1)->value('sort'));
        $this->assertSame('keep', Storage::disk('media')->get('docs/sentinel.txt'));
    }

    #[Test]
    #[TestWith(['csv'])]
    #[TestWith(['xlsx'])]
    public function demo_exports_write_response_files_inside_the_demo_runtime_and_reset_removes_them(string $format): void
    {
        config(['excel.temporary_files.remote_disk' => 'work', 'excel.temporary_files.remote_prefix' => '../work/']);
        $this->configureSandbox();
        $this->artisan('eracms:demo-reset')->assertSuccessful();
        $this->actingAs(AdminUser::where('email', 'su@demo.example.test')->firstOrFail(), 'admin');

        $response = $this->get(route('admin_exportlist', ['section' => 'articles', 'format' => $format]));

        $response->assertOk()->assertDownload('articles-'.date('Y-m-d').'.'.$format);
        $file = $response->baseResponse->getFile();
        $this->assertSame($this->sandbox.'/storage/demo/framework/cache/laravel-excel', $file->getPath());
        $this->assertNotEmpty($file->getContent());
        $this->assertNull(config('excel.temporary_files.remote_disk'));
        $this->assertNull(config('excel.temporary_files.remote_prefix'));
        $this->assertDirectoryDoesNotExist($this->sandbox.'/storage/framework/cache/laravel-excel');

        $this->artisan('eracms:demo-reset')->assertSuccessful();

        $this->assertFileDoesNotExist($file->getPathname());
    }

    #[Test]
    public function reset_refuses_a_reconfigured_work_database(): void
    {
        $this->configureSandbox();
        File::put($this->sandbox.'/work.sqlite', 'keep');
        config(['database.connections.sqlite.database' => $this->sandbox.'/work.sqlite']);

        $this->artisan('eracms:demo-reset')->assertFailed();

        $this->assertSame('keep', File::get($this->sandbox.'/work.sqlite'));
    }

    #[Test]
    public function reset_refuses_symlinks_inside_demo_files(): void
    {
        $this->configureSandbox();
        File::ensureDirectoryExists($this->sandbox.'/public/demo-media');
        File::put($this->sandbox.'/work-file', 'keep');
        symlink($this->sandbox.'/work-file', $this->sandbox.'/public/demo-media/escape');

        $this->artisan('eracms:demo-reset')->assertFailed();

        $this->assertSame('keep', File::get($this->sandbox.'/work-file'));
    }

    #[Test]
    #[TestWith(['filesystems.disks.media.root', '/not-demo'])]
    #[TestWith(['filesystems.disks.images.root', '/not-demo'])]
    #[TestWith(['session.files', '/not-demo'])]
    #[TestWith(['cache.stores.file.path', '/not-demo'])]
    #[TestWith(['excel.temporary_files.local_path', '/not-demo'])]
    #[TestWith(['excel.temporary_files.remote_disk', 'work'])]
    #[TestWith(['view.compiled', '/not-demo'])]
    #[TestWith(['mail.default', 'smtp'])]
    #[TestWith(['queue.default', 'sync'])]
    #[TestWith(['database.connections.sqlite.url', 'sqlite:///not-demo'])]
    public function reset_refuses_effective_targets_outside_the_demo(string $key, string $value): void
    {
        $this->configureSandbox();
        config([$key => $value]);

        $this->artisan('eracms:demo-reset')->assertFailed();

        $this->assertFileDoesNotExist($this->sandbox.'/storage/demo/demo.sqlite');
    }

    #[Test]
    public function reset_refuses_a_linked_environment_file(): void
    {
        $this->configureSandbox();
        File::move($this->sandbox.'/.env.demo', $this->sandbox.'/work.env');
        symlink($this->sandbox.'/work.env', $this->sandbox.'/.env.demo');

        $this->artisan('eracms:demo-reset')->assertFailed();

        $this->assertSame('APP_ENV=demo', File::get($this->sandbox.'/work.env'));
    }

    #[Test]
    public function reset_refuses_hard_linked_database_files(): void
    {
        $this->configureSandbox();
        File::put($this->sandbox.'/work.sqlite', 'keep');
        link($this->sandbox.'/work.sqlite', $this->sandbox.'/storage/demo/demo.sqlite');

        $this->artisan('eracms:demo-reset')->assertFailed();

        $this->assertSame('keep', File::get($this->sandbox.'/work.sqlite'));
    }

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function demo_startup_refuses_missing_environment_file_and_cached_work_configuration(bool $cached): void
    {
        $this->sandbox = realpath(sys_get_temp_dir()).'/eracms-demo-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($this->sandbox);
        $cache = $this->sandbox.'/config.php';
        if ($cached) {
            File::put($this->sandbox.'/.env.demo', 'APP_ENV=demo');
            File::put($cache, '<?php return ["app" => ["env" => "local"]];');
        }
        $bootstrap = base_path('bootstrap/app.php');

        $result = Process::env(['APP_ENV' => 'demo', 'APP_CONFIG_CACHE' => $cache])->run([
            PHP_BINARY, '-r', 'require dirname($argv[1], 2)."/vendor/autoload.php"; $app = require $argv[1]; $app->setBasePath($argv[2]); $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();',
            $bootstrap, $this->sandbox,
        ]);

        $this->assertNotSame(0, $result->exitCode());
        $this->assertStringContainsString('Demo startup refused', $result->output().$result->errorOutput());
        $this->assertFileDoesNotExist($this->sandbox.'/storage/demo/demo.sqlite');
        if ($cached) {
            $this->assertSame('<?php return ["app" => ["env" => "local"]];', File::get($cache));
        }
    }

    #[Test]
    public function demo_startup_refuses_a_conflicting_external_environment(): void
    {
        $this->sandbox = realpath(sys_get_temp_dir()).'/eracms-demo-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($this->sandbox);
        File::put($this->sandbox.'/.env.demo', 'APP_ENV=demo');
        $bootstrap = base_path('bootstrap/app.php');

        $result = Process::env(['APP_ENV' => 'local', 'APP_CONFIG_CACHE' => $this->sandbox.'/config.php'])->run([
            PHP_BINARY, '-r', 'require dirname($argv[1], 2)."/vendor/autoload.php"; $app = require $argv[1]; $app->setBasePath($argv[2]); $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();',
            $bootstrap, $this->sandbox, '--env=demo',
        ]);

        $this->assertNotSame(0, $result->exitCode());
        $this->assertStringContainsString('Demo startup refused', $result->output().$result->errorOutput());
        $this->assertFileDoesNotExist($this->sandbox.'/storage/demo/demo.sqlite');
    }

    #[Test]
    public function demo_forms_images_and_uploads_use_only_the_demo_media_roots(): void
    {
        $this->configureSandbox();
        $this->artisan('eracms:demo-reset')->assertSuccessful();
        $this->actingAs(AdminUser::where('email', 'su@demo.example.test')->firstOrFail(), 'admin');

        $response = $this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk();
        $this->assertStringContainsString('/demo-media/images/cache/', json_encode($response->json(), JSON_UNESCAPED_SLASHES));
        $this->assertNotEmpty(Storage::disk('images_cache')->allFiles());
        $this->assertSame('/demo-media/public/demo.png', Storage::disk('public')->url('demo.png'));
        $this->assertNotNull(Example::findOrFail(1)->thumbnailUrl());
        $this->get(route('admin_edit', ['section' => 'examples', 'id' => 1]))->assertOk();
        $upload = $this->post('/'.admin_resolve_path().'/api/filePond/HpSlider/image', [
            '_token' => csrf_token(), 'section' => 'hpsliders', 'filePond' => UploadedFile::fake()->image('uploaded.png', 10, 10),
        ]);
        $upload->assertOk()->assertJsonPath('status', 'OK');
        $file = $upload->json('data.file_name');
        $this->assertFileExists($this->sandbox.'/public/demo-media/images/hpsliders/'.$file);
        $this->assertFileDoesNotExist($this->sandbox.'/public/media/images/hpsliders/'.$file);
        $this->assertSame($this->sandbox.'/public/demo-media/images/uploaded.png', ma_public_asset_path(config('eraCms.admin.path.img_repository').'uploaded.png'));
    }

    private function configureSandbox(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertFalse(app()->configurationIsCached());
        $this->sandbox = realpath(sys_get_temp_dir()).'/eracms-demo-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($this->sandbox);
        $databasePath = database_path();
        app()->setBasePath($this->sandbox);
        app()->useDatabasePath($databasePath);
        app()->loadEnvironmentFrom('.env.demo');
        app()->instance('env', 'demo');
        File::put($this->sandbox.'/.env.demo', 'APP_ENV=demo');
        config(['eraCms.demo.password_hash' => Hash::make('Demo-test-password')]);
        // Reproduce the config-time storage path without risking the working runtime on regression.
        config(['excel.temporary_files.local_path' => $this->sandbox.'/storage/framework/cache/laravel-excel']);
        new DemoServiceProvider(app())->register();
        DB::purge('sqlite');
        Storage::forgetDisk(array_keys(config('filesystems.disks')));
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    private function snapshot(): array
    {
        $snapshot = [];
        foreach (['adminusers', 'roles', 'adminuser_role', 'users', 'articles', 'article_translations', 'examples', 'example_translations', 'example_article', 'hpsliders', 'hp_slider_translations', 'discounts', 'orders', 'order_items', 'payments', 'payment_methods', 'payment_method_translations', 'carts', 'cart_items', 'products', 'product_translations', 'addresses', 'countries', 'settings', 'order_status', 'order_status_translations'] as $table) {
            $snapshot[$table] = DB::table($table)->get()->map(fn (object $row): array => (array) $row)->all();
        }

        return $snapshot;
    }
}
