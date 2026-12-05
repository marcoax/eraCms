<?php

namespace App\Console\Commands\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Support\ConfigurationUrlParser;
use PDOException;
use Throwable;

/**
 * Tries a set of connection parameters on a temporary connection, closed after use, and creates the database when it is missing.
 */
class DatabaseConnectionVerifier
{
    public const string CONNECTED = 'connected';

    public const string UNKNOWN_DATABASE = 'unknown_database';

    public const string FAILED = 'failed';

    private const string TEMPORARY_CONNECTION = 'eracms_connection_check';

    /** MySQL and MariaDB server error ER_BAD_DB_ERROR: the server answers but the database does not exist. */
    private const int UNKNOWN_DATABASE_ERROR = 1049;

    public function __construct(private readonly ConnectionFactory $connections) {}

    /**
     * Checks the database connection the application uses now (database.default), as the steps after it will.
     *
     * @return array{status: string, message: string}
     */
    public function verifyDefaultConnection(): array
    {
        /** @var array<string, mixed> $configuration */
        $configuration = config('database.connections.'.config('database.default'), []);

        return $this->verify($configuration);
    }

    /**
     * Checks whether the database connection parameters connect.
     *
     * @param  array<string, mixed>  $configuration
     * @return array{status: string, message: string}
     */
    public function verify(array $configuration): array
    {
        $connection = null;

        try {
            $connection = $this->temporaryConnection($configuration);
            $connection->getPdo();

            return ['status' => self::CONNECTED, 'message' => ''];
        } catch (Throwable $exception) {
            $unknownDatabase = $exception instanceof PDOException && $this->driverErrorCode($exception) === self::UNKNOWN_DATABASE_ERROR;

            return [
                'status' => $unknownDatabase ? self::UNKNOWN_DATABASE : self::FAILED,
                'message' => $this->describeFailure($exception),
            ];
        } finally {
            $connection?->disconnect();
        }
    }

    /**
     * Creates the database on a connection with no database selected, with the charset and collation of the configuration.
     *
     * @param  array<string, mixed>  $configuration
     * @return string|null null once created, otherwise why it failed
     */
    public function createDatabase(array $configuration): ?string
    {
        $connection = null;

        try {
            $destination = new ConfigurationUrlParser()->parseConfiguration($configuration);
            $connection = $this->temporaryConnection([...$destination, 'database' => null]);
            $connection->getSchemaBuilder()->createDatabase((string) $destination['database']);

            return null;
        } catch (Throwable $exception) {
            return $this->describeFailure($exception);
        } finally {
            $connection?->disconnect();
        }
    }

    /**
     * @param  array<string, mixed>  $configuration
     */
    private function temporaryConnection(array $configuration): Connection
    {
        return $this->connections->make(
            new ConfigurationUrlParser()->parseConfiguration($configuration),
            self::TEMPORARY_CONNECTION,
        );
    }

    /**
     * A fixed description per driver error: MySQL messages can carry the account name, and no masking catches every credential.
     */
    private function describeFailure(Throwable $exception): string
    {
        if (! $exception instanceof PDOException) {
            return 'The connection parameters are not valid.';
        }

        if (str_contains($exception->getMessage(), 'could not find driver')) {
            return 'The pdo_mysql PHP extension is not installed or not enabled.';
        }

        $code = $this->driverErrorCode($exception);

        return match ($code) {
            1044 => 'Access denied: the user has no privileges on this database.',
            1045 => 'Access denied: the server rejected the username or password.',
            self::UNKNOWN_DATABASE_ERROR => 'The database does not exist.',
            2002, 2003, 2005 => 'The database server could not be reached: check the host, the port and that MySQL is running.',
            2006, 2013 => 'The database server closed the connection.',
            default => $code === 0 ? 'The database server refused the request.' : "The database server refused the request with error {$code}.",
        };
    }

    /**
     * A failed query reports the SQLSTATE as its code and the MySQL error in errorInfo; a failed connection reports the MySQL error as its code.
     */
    private function driverErrorCode(PDOException $exception): int
    {
        return (int) ($exception->errorInfo[1] ?? $exception->getCode());
    }
}
