<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\ModuleBuilder\ModuleGenerator;
use App\Console\Commands\Support\ModuleBuilder\ModulePlan;
use App\Console\Commands\Support\ModuleBuilder\ModuleSpec;
use App\Console\Commands\Support\ModuleBuilder\ModuleSpecException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * Generates an admin CRUD module from a JSON spec: migration, install SQL, model, factory,
 * optional builder, Admin Section, labels and admin feature test.
 */
class EraMakeModule extends Command
{
    /**
     * @var string
     */
    protected $signature = 'eracms:make-module
        {--spec= : Path to the JSON module spec}
        {--dry-run : Show the plan without writing anything}
        {--json : Print the plan as JSON}';

    /**
     * @var string
     */
    protected $description = 'Generate an admin CRUD module from a JSON spec';

    public function handle(): int
    {
        $specPath = (string) $this->option('spec');

        if ($specPath === '' || ! is_file($specPath)) {
            $this->error("The spec file [$specPath] was not found: pass it with --spec=<file>.");

            return self::FAILURE;
        }

        try {
            $data = json_decode((string) file_get_contents($specPath), true, flags: JSON_THROW_ON_ERROR);
            $spec = ModuleSpec::fromArray(is_array($data) ? $data : []);
            $plan = new ModuleGenerator(base_path())->plan($spec, now()->format('Y_m_d_His'));
        } catch (JsonException $exception) {
            $this->error('The spec is not valid JSON: '.$exception->getMessage());

            return self::FAILURE;
        } catch (ModuleSpecException $exception) {
            $this->error('The spec has '.count($exception->problems).' '.Str::plural('problem', count($exception->problems)).'; nothing was written:');

            foreach ($exception->problems as $problem) {
                $this->line('  - '.$problem);
            }

            return self::FAILURE;
        }

        if ($this->option('json')) {
            $this->output->writeln((string) json_encode($plan->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), OutputInterface::OUTPUT_RAW);
        } else {
            $this->renderPlan($plan);
        }

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        [$problems, $unrolled] = $this->write($plan);

        if ($problems !== []) {
            $this->error($unrolled === []
                ? 'Writing the module failed and every file was rolled back:'
                : 'Writing the module failed and some files could not be rolled back:');

            foreach ([...$problems, ...$unrolled] as $problem) {
                $this->line('  - '.$problem);
            }

            return self::FAILURE;
        }

        if (! $this->option('json')) {
            $this->info("Module [{$spec->entity}] generated. Run php artisan migrate, then the generated admin test.");
        }

        return self::SUCCESS;
    }

    private function renderPlan(ModulePlan $plan): void
    {
        $summary = $plan->toArray();
        $roles = implode(', ', array_map(OutputFormatter::escape(...), $summary['roles']));

        $this->info("Module {$summary['entity']}: table {$summary['table']}, Admin Section {$summary['section']} in the {$summary['group']} group, roles $roles.");
        $this->line('Create:');

        foreach ($summary['create'] as $path) {
            $this->line('  + '.$path);
        }

        $this->line('Modify:');

        foreach ($summary['modify'] as $path) {
            $this->line('  ~ '.$path);
        }

        $forms = array_column($summary['form'], null, 'field');

        $this->table(
            ['Column', 'Type', 'Nullable', 'Default', 'Form object', 'Required'],
            array_map(fn (array $column): array => [
                $column['name'], $column['type'], $column['nullable'] ? 'yes' : 'no', $column['default'] ?? '',
                $forms[$column['name']]['object'] ?? '-', isset($forms[$column['name']]) ? ($forms[$column['name']]['required'] ? 'yes' : 'no') : '-',
            ], $summary['columns']),
        );

        foreach ($summary['labels'] as $label) {
            $this->line("Label {$label['key']} ({$label['locale']}): ".OutputFormatter::escape($label['label']));
        }

        if ($summary['published_filter'] !== null) {
            $this->line('Builder: '.$summary['published_filter']);
        }

        foreach ($summary['defaults'] as $key => $value) {
            $this->line("Default $key: $value");
        }
    }

    /**
     * Writes the plan, then lints the PHP and reloads the section config; when a write or a check fails,
     * restores the shared files and deletes the created ones, going on past a path it cannot roll back.
     *
     * @return array{list<string>, list<string>} the problems, then the paths left unrolled
     */
    private function write(ModulePlan $plan): array
    {
        $originals = [];

        foreach ($plan->modifies as $path => $content) {
            $originals[$path] = (string) file_get_contents(base_path($path));
        }

        try {
            foreach ([...$plan->creates, ...$plan->modifies] as $path => $content) {
                if (! is_dir(dirname(base_path($path)))) {
                    mkdir(dirname(base_path($path)), 0755, true);
                }

                if (file_put_contents(base_path($path), $content) === false) {
                    throw new RuntimeException("Could not write $path.");
                }
            }

            $problems = $this->check($plan);
        } catch (Throwable $exception) {
            $problems = [$exception->getMessage()];
        }

        if ($problems === []) {
            return [[], []];
        }

        $unrolled = [];

        foreach ($originals as $path => $content) {
            try {
                if (file_put_contents(base_path($path), $content) === false) {
                    throw new RuntimeException('the write failed');
                }
            } catch (Throwable $exception) {
                $unrolled[] = "could not restore $path: ".$exception->getMessage();
            }
        }

        foreach (array_keys($plan->creates) as $path) {
            try {
                if (is_file(base_path($path)) && ! unlink(base_path($path))) {
                    throw new RuntimeException('the delete failed');
                }
            } catch (Throwable $exception) {
                $unrolled[] = "could not remove $path: ".$exception->getMessage();
            }
        }

        return [$problems, $unrolled];
    }

    /**
     * @return list<string>
     */
    private function check(ModulePlan $plan): array
    {
        $problems = [];

        foreach (array_keys([...$plan->creates, ...$plan->modifies]) as $path) {
            if (! str_ends_with($path, '.php')) {
                continue;
            }

            $lint = Process::run([PHP_BINARY, '-l', base_path($path)]);

            if (! $lint->successful()) {
                $problems[] = "$path: ".trim($lint->output().$lint->errorOutput());
            }
        }

        if ($problems !== []) {
            return $problems;
        }

        $config = require base_path(ModuleGenerator::SECTION_CONFIG);

        if (! is_array($config) || ! isset($config['section'][$plan->spec->sectionKey()])) {
            return [ModuleGenerator::SECTION_CONFIG." does not define the section [{$plan->spec->sectionKey()}] after the insertion."];
        }

        Config::set('eraCms.admin.list', $config);

        return [];
    }
}
