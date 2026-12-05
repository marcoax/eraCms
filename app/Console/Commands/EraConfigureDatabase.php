<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\DatabaseConnectionVerifier;
use App\Console\Commands\Support\Traits\DetectsDeclaredProduction;
use App\Console\Commands\Support\Traits\WritesEnvironmentFile;
use Dotenv\Dotenv;
use Dotenv\Exception\ExceptionInterface as DotenvException;
use Illuminate\Console\Command;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Console\Question\Question;
use Throwable;

class EraConfigureDatabase extends Command
{
    use DetectsDeclaredProduction;
    use WritesEnvironmentFile;

    private const int MAX_ATTEMPTS = 3;

    /**
     * @var string
     */
    protected $signature = 'eracms:configure-database';

    /**
     * @var string
     */
    protected $description = 'Configure the MySQL database connection of a first installation (DB_* in .env), creating the database when it does not exist';

    public function handle(DatabaseConnectionVerifier $verifier): int
    {
        if ($this->productionIsDeclared() || $this->getLaravel()->isProduction()) {
            $this->error('eracms:configure-database cannot run in a production environment.');

            return self::FAILURE;
        }

        /** @var array<string, mixed> $parameters */
        $parameters = config('database.connections.mysql');
        $current = $verifier->verifyDefaultConnection();

        if ($current['status'] === DatabaseConnectionVerifier::CONNECTED) {
            $this->warnAboutOverridingParameters($parameters);
            $this->warn('The database connection works, so the database is already configured. Change its parameters manually in .env.');

            return self::SUCCESS;
        }

        $this->warn('The database connection does not work: '.$current['message']);
        $this->line('Current database parameters: '.$this->describeDestination($parameters));
        $this->warnAboutOverridingParameters($parameters);

        if (! $this->input->isInteractive()) {
            $this->error('Run [php artisan eracms:configure-database] interactively to enter the database parameters.');

            return self::FAILURE;
        }

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $candidate = $this->askParameters($parameters);

            if ($candidate === null) {
                continue;
            }

            $parameters = $candidate;
            $overriddenKeys = $this->keysOverriddenByTheServer($candidate);

            if ($overriddenKeys !== []) {
                $this->error('The server environment sets ['.implode('], [', $overriddenKeys).'], which takes precedence over .env: the values entered would be ignored on the next boot. Unset these variables or give them the values entered, then rerun [php artisan eracms:configure-database].');

                return self::FAILURE;
            }

            $result = $verifier->verify($candidate);

            if ($result['status'] === DatabaseConnectionVerifier::UNKNOWN_DATABASE) {
                return $this->createDatabaseAndSave($verifier, $candidate);
            }

            if ($result['status'] === DatabaseConnectionVerifier::CONNECTED) {
                return $this->save($candidate);
            }

            $this->error('The connection failed: '.$result['message']);
        }

        $this->error('The database connection failed on every attempt. Check the parameters, then rerun [php artisan eracms:configure-database].');

        return self::FAILURE;
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>|null
     */
    private function askParameters(array $parameters): ?array
    {
        $host = $this->askValidated('Database host', (string) ($parameters['host'] ?? ''), ['required'], 'The database host is required.');
        $port = $this->askValidated('Database port', (string) ($parameters['port'] ?? ''), ['required', 'integer', 'between:1,65535'], 'The port must be a number between 1 and 65535.');
        $database = $this->askValidated('Database name', (string) ($parameters['database'] ?? ''), ['required', 'regex:/\A[A-Za-z0-9_$-]{1,64}\z/'], 'The database name is required and may contain only letters, digits, underscores, dashes and dollar signs, up to 64 characters.');
        $username = $this->askValidated('Database username', (string) ($parameters['username'] ?? ''), ['required'], 'The database username is required.');
        $password = $this->askPassword((string) ($parameters['password'] ?? ''));

        if ($this->environmentReadsDifferently($password)) {
            $this->error('Laravel would read this password differently from .env: it converts true, false, empty and null and strips matching surrounding quotes. Choose another database password.');

            return null;
        }

        return [
            ...$parameters,
            'driver' => 'mysql',
            'host' => $host,
            'port' => $port,
            'database' => $database,
            'username' => $username,
            'password' => $password,
        ];
    }

    /**
     * Asks again until the answer passes the rules, so an invalid value is reported right after it is typed.
     *
     * @param  list<string>  $rules
     */
    private function askValidated(string $question, string $default, array $rules, string $message): string
    {
        while (true) {
            $answer = $this->askWithDefault($question, $default);

            if (Validator::make(['answer' => $answer], ['answer' => $rules])->passes()) {
                return $answer;
            }

            $this->error($message);
        }
    }

    private function askWithDefault(string $question, string $default): string
    {
        return trim((string) ($this->ask($question, $default) ?? $default));
    }

    /**
     * An empty answer keeps the current password unless the operator explicitly asks for an empty one.
     */
    private function askPassword(string $currentPassword): string
    {
        $question = new Question('Database password (leave empty to keep the current one)')
            ->setHidden(true)
            ->setHiddenFallback(false)
            ->setTrimmable(false);
        $password = (string) preg_replace('/\R\z/', '', (string) $this->output->askQuestion($question));

        if ($password !== '' || $currentPassword === '') {
            return $password;
        }

        return $this->confirm('Keep the current database password?', true) ? $currentPassword : '';
    }

    /**
     * @see Env::getOption() the coercion config/database.php applies to DB_PASSWORD on the next boot
     */
    private function environmentReadsDifferently(string $value): bool
    {
        return in_array(strtolower($value), ['true', '(true)', 'false', '(false)', 'empty', '(empty)', 'null', '(null)'], true)
            || preg_match('/\A([\'"]).*\1\z/', $value) === 1;
    }

    /**
     * @param  array<string, mixed>  $candidate
     */
    private function createDatabaseAndSave(DatabaseConnectionVerifier $verifier, array $candidate): int
    {
        $database = $this->effectiveDatabaseName($candidate);
        $manualCreation = "Create the database [{$database}] manually, then rerun [php artisan eracms:configure-database].";

        if (! $this->confirm("The database [{$database}] does not exist. Would you like to create it?", true)) {
            $this->error($manualCreation);

            return self::FAILURE;
        }

        $creationError = $verifier->createDatabase($candidate);

        if ($creationError !== null) {
            $this->error("The database [{$database}] could not be created: {$creationError}");
            $this->error($manualCreation);

            return self::FAILURE;
        }

        $result = $verifier->verify($candidate);

        if ($result['status'] !== DatabaseConnectionVerifier::CONNECTED) {
            $this->error("The database [{$database}] was created, but the connection failed: {$result['message']}");

            return self::FAILURE;
        }

        $this->info("Database [{$database}] created.");

        return $this->save($candidate);
    }

    /**
     * @param  array<string, mixed>  $candidate
     */
    private function save(array $candidate): int
    {
        $saved = $this->writeEnvironment($this->environmentValues($candidate));

        if (! $saved) {
            $this->error('The database parameters could not be saved. Ensure the environment file exists and is writable.');

            return self::FAILURE;
        }

        config()->set('database.default', 'mysql');
        config()->set('database.connections.mysql', $candidate);
        DB::purge('mysql');

        if ($this->call('config:clear') !== self::SUCCESS) {
            $this->error('The database parameters were saved, but the configuration cache could not be cleared.');

            return self::FAILURE;
        }

        $this->info('Database parameters saved: '.$this->describeDestination($candidate));

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $candidate
     * @return array<string, string>
     */
    private function environmentValues(array $candidate): array
    {
        return [
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) $candidate['host'],
            'DB_PORT' => (string) $candidate['port'],
            'DB_DATABASE' => (string) $candidate['database'],
            'DB_USERNAME' => (string) $candidate['username'],
            'DB_PASSWORD' => (string) $candidate['password'],
        ];
    }

    /**
     * Laravel never lets .env replace a variable the server defines: a value differing from the file's can only come from the server.
     *
     * @param  array<string, mixed>  $candidate
     * @return list<string>
     */
    private function keysOverriddenByTheServer(array $candidate): array
    {
        $contents = @file_get_contents($this->getLaravel()->environmentFilePath());

        try {
            $declared = $contents === false ? [] : Dotenv::parse($contents);
        } catch (DotenvException) {
            $declared = [];
        }

        return array_keys(array_filter(
            $this->environmentValues($candidate),
            static fn (string $value, string $key): bool => ! in_array(Env::getRepository()->get($key), [null, $value, $declared[$key] ?? null], true),
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function warnAboutOverridingParameters(array $parameters): void
    {
        if (filled($parameters['url'] ?? null)) {
            $this->warn('DB_URL is set: it takes precedence over the parameters entered here.');
        }

        if (filled($parameters['unix_socket'] ?? null)) {
            $this->warn('DB_SOCKET is set: the connection uses the socket instead of the host and port entered here.');
        }
    }

    /**
     * Driver, host, port and database name of the connection the parameters really reach, never the password.
     *
     * @param  array<string, mixed>  $parameters
     */
    private function describeDestination(array $parameters): string
    {
        $destination = $this->effectiveParameters($parameters);
        $driver = (string) ($destination['driver'] ?? 'mysql');
        $database = (string) ($destination['database'] ?? '');

        if (filled($destination['unix_socket'] ?? null)) {
            return "{$driver} via socket {$destination['unix_socket']}, database [{$database}]";
        }

        return "{$driver} on {$destination['host']}:{$destination['port']}, database [{$database}]";
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function effectiveDatabaseName(array $parameters): string
    {
        return (string) ($this->effectiveParameters($parameters)['database'] ?? '');
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private function effectiveParameters(array $parameters): array
    {
        try {
            return new ConfigurationUrlParser()->parseConfiguration($parameters);
        } catch (Throwable) {
            return $parameters;
        }
    }
}
