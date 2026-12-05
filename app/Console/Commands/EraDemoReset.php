<?php

namespace App\Console\Commands;

use App\Providers\DemoServiceProvider;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Recreate only the local demo's database, uploads, sessions and caches. Stop the demo server first. */
class EraDemoReset extends Command
{
    protected $signature = 'eracms:demo-reset';

    protected $description = 'Restore the isolated local demo to its deterministic 30-Example baseline';

    public function handle(): int
    {
        try {
            DemoServiceProvider::assertIsolated();
            if (password_get_info((string) config('eraCms.demo.password_hash'))['algoName'] !== 'bcrypt') {
                throw new RuntimeException('Set DEMO_PASSWORD_HASH to a bcrypt hash in .env.demo before resetting.');
            }
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        DB::purge('sqlite');
        File::ensureDirectoryExists(base_path('storage/demo'));
        if (! file_exists(base_path('storage/demo/demo.sqlite'))) {
            File::put(base_path('storage/demo/demo.sqlite'), '');
        }
        if ($this->call('migrate:fresh', ['--database' => 'sqlite', '--force' => true, '--no-interaction' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        foreach ([public_path('demo-media'), storage_path('app'), storage_path('framework'), storage_path('logs')] as $directory) {
            if (is_dir($directory) && ! File::deleteDirectory($directory)) {
                throw new RuntimeException('Could not clear the demo files. Stop the server and retry the reset.');
            }
        }
        foreach (['framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
            File::ensureDirectoryExists(storage_path($directory));
        }
        Storage::forgetDisk(array_keys(config('filesystems.disks')));
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAIAAACQkWg2AAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAGUlEQVQokWNUTX7NQApgIkn1qIZRDUNKAwCg0AGTFlXnpgAAAABJRU5ErkJggg==');
        foreach (['examples/demo.png', 'hpsliders/demo.png', 'placeholder.png'] as $path) {
            Storage::disk('images')->put($path, $image);
        }
        if ($this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true, '--no-interaction' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        $this->info('Demo restored: 30 Examples, 30 related Articles; demo files and sessions reset.');

        return self::SUCCESS;
    }
}
