<?php

namespace App\Providers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;
use Monolog\Handler\NullHandler;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/** Local demo isolation is applied before application providers can resolve any storage or database. */
class DemoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (! $this->app->environment('demo')) {
            return;
        }

        $runtime = base_path('storage/demo');
        $media = public_path('demo-media');
        $this->app->useStoragePath($runtime);
        config([
            'database.default' => 'sqlite',
            'database.connections' => ['sqlite' => [
                'driver' => 'sqlite', 'database' => $runtime.'/demo.sqlite',
                'prefix' => '', 'foreign_key_constraints' => true,
            ]],
            'cache.default' => 'array',
            'cache.stores' => [
                'file' => ['driver' => 'file', 'path' => $runtime.'/framework/cache/data'],
                'array' => ['driver' => 'array', 'serialize' => false],
            ],
            'session.driver' => 'file', 'session.files' => $runtime.'/framework/sessions',
            'session.cookie' => 'eracms_demo_session', 'session.domain' => null,
            'view.compiled' => $runtime.'/framework/views',
            'excel.temporary_files.local_path' => $runtime.'/framework/cache/laravel-excel',
            'excel.temporary_files.remote_disk' => null, 'excel.temporary_files.remote_prefix' => null,
            'logging.default' => 'single',
            'logging.channels' => [
                'single' => ['driver' => 'single', 'path' => $runtime.'/logs/laravel.log'],
                'store' => ['driver' => 'single', 'path' => $runtime.'/logs/store.log'],
                'null' => ['driver' => 'monolog', 'handler' => NullHandler::class],
            ],
            'logging.deprecations.channel' => 'null',
            'filesystems.default' => 'local',
            'filesystems.disks' => [], 'filesystems.links' => [],
            'mail.default' => 'array', 'mail.mailers' => ['array' => ['transport' => 'array']],
            'queue.default' => 'null', 'queue.connections' => ['null' => ['driver' => 'null']],
            'queue.failed.driver' => 'null',
            'broadcasting.default' => 'null', 'broadcasting.connections' => ['null' => ['driver' => 'null']],
            'services' => [], 'paypal' => [], 'app.asset_url' => null,
            'eraCms.admin.path.assets' => '',
            'eraCms.capabilities.store' => false,
            'debugbar.enabled' => false, 'newdebugbar.enabled' => false,
        ]);

        // The existing installer reads mysql.database while Artisan registers its commands.
        config(['database.connections.mysql' => config('database.connections.sqlite')]);
        foreach (self::diskRoots() as $disk => $root) {
            $url = str_starts_with($root, $media) ? '/demo-media'.substr($root, strlen($media)) : '/storage';
            config(['filesystems.disks.'.$disk => [
                'driver' => 'local', 'root' => $root, 'url' => $url, 'throw' => true,
            ]]);
        }
        foreach ([
            'repository' => '', 'img_repository' => 'images/', 'img_save' => 'images/cache/',
            'doc_repository' => 'docs/', 'video_repository' => 'video/', 'users_repository' => 'users/',
            'media_img_repository' => 'images/', 'media_doc_repository' => 'docs/', 'media_video_repository' => 'video/',
        ] as $key => $suffix) {
            config(['eraCms.admin.path.'.$key => 'demo-media/'.$suffix]);
        }

        self::assertIsolated();
        foreach (['framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
            File::ensureDirectoryExists($runtime.'/'.$directory);
        }
    }

    public function boot(): void
    {
        if ($this->app->environment('demo')) {
            Http::preventStrayRequests();
        }
    }

    /** Fail closed before a demo reset or startup can reach a working database or linked files. */
    public static function assertIsolated(): void
    {
        $app = app();
        $runtime = base_path('storage/demo');
        if (! $app->environment('demo') || $app->environmentFile() !== '.env.demo'
            || ! is_file($app->basePath('.env.demo')) || is_link($app->basePath('.env.demo')) || $app->configurationIsCached() || $app->routesAreCached()
            || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== $runtime.'/demo.sqlite'
            || config('database.connections.sqlite.url') || $app->storagePath() !== $runtime
            || config('session.driver') !== 'file' || config('session.files') !== $runtime.'/framework/sessions'
            || config('cache.default') !== 'array'
            || config('cache.stores.file.path') !== $runtime.'/framework/cache/data'
            || config('view.compiled') !== $runtime.'/framework/views'
            || config('excel.temporary_files.local_path') !== $runtime.'/framework/cache/laravel-excel'
            || config('excel.temporary_files.remote_disk') !== null
            || config('mail.default') !== 'array' || config('queue.default') !== 'null') {
            throw new RuntimeException('Demo isolation refused: use .env.demo without config/route caches and dedicated demo targets.');
        }
        foreach (self::diskRoots() as $disk => $root) {
            if (config('filesystems.disks.'.$disk.'.driver') !== 'local'
                || config('filesystems.disks.'.$disk.'.root') !== $root) {
                throw new RuntimeException('Demo isolation refused: a filesystem disk points outside the demo.');
            }
        }
        foreach ([$runtime, $app->publicPath('demo-media')] as $root) {
            $path = $root;
            while ($path !== dirname($path)) {
                if (is_link($path) || (file_exists($path) && realpath($path) !== $path)) {
                    throw new RuntimeException('Demo isolation refused: linked paths are not permitted.');
                }
                $path = dirname($path);
            }
            if (! is_dir($root)) {
                continue;
            }
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                if ($file->isLink() || ($file->isFile() && stat($file->getPathname())['nlink'] !== 1)) {
                    throw new RuntimeException('Demo isolation refused: linked files are not permitted.');
                }
            }
        }
    }

    /** @return array<string, string> */
    private static function diskRoots(): array
    {
        $runtime = base_path('storage/demo');
        $media = public_path('demo-media');

        return [
            'local' => $runtime.'/app', 'public' => $media.'/public',
            'media' => $media, 'images' => $media.'/images', 'images_cache' => $media.'/images/cache',
            'docs' => $media.'/docs', 'users' => $media.'/users',
        ];
    }
}
