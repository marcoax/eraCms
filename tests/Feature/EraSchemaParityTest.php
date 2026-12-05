<?php

namespace Tests\Feature;

use App\Console\Commands\EraSchemaParity;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EraSchemaParityTest extends TestCase
{
    #[Test]
    #[TestWith([true, false, 0])]
    #[TestWith([false, false, 0])]
    #[TestWith([true, true, 1])]
    public function the_activation_naming_advisory_does_not_change_the_parity_exit_status(bool $legacy, bool $drift, int $exitCode): void
    {
        config(['database.default' => 'mysql', 'database.connections.mysql.database' => 'test_catalogue']);
        DB::shouldReceive('select')->twice()->with('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', Mockery::type('array'))->andReturn([]);
        DB::shouldReceive('statement')->times(4)->andReturnTrue();
        DB::shouldReceive('purge')->times(4);
        DB::shouldReceive('getConnections')->andReturn([]);

        $definition = "CREATE TABLE `items` (\n  `is_active` tinyint(1) DEFAULT '1',\n  `featured` tinyint(1) DEFAULT '0'";
        if ($legacy) {
            $definition .= ",\n  `pub` tinyint(1) DEFAULT '1'";
        }

        foreach (['schema_parity_dump', 'schema_parity_migrations'] as $name) {
            $connection = Mockery::mock(ConnectionInterface::class);
            DB::shouldReceive('connection')->with($name)->andReturn($connection);
            $connection->expects('select')->with('SHOW TABLES')->andReturn([(object) ['name' => 'items']]);
            $columns = $definition;
            if ($name === 'schema_parity_dump') {
                $connection->expects('unprepared')->with(Mockery::type('string'))->andReturnTrue();
                if ($drift) {
                    $columns .= ",\n  `extra` int NOT NULL";
                }
            }
            $connection->expects('select')->with('SHOW CREATE TABLE `items`')
                ->andReturn([(object) ['Create Table' => $columns."\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"]]);
        }

        $commandMock = $this->partialMock(EraSchemaParity::class);
        $commandMock->__construct();
        $commandMock->expects('callSilent')
            ->with('migrate', ['--database' => 'schema_parity_migrations', '--force' => true])->andReturn(0);

        $command = $this->artisan('eracms:schema-parity');
        $warning = 'Nonstandard activation column [items.pub]; use is_active.';
        if ($legacy) {
            $command->expectsOutput($warning);
        } else {
            $command->doesntExpectOutputToContain('Nonstandard activation column');
        }
        $command->doesntExpectOutputToContain('[items.is_active]')->doesntExpectOutputToContain('[items.featured]');
        $command->expectsOutput($drift ? '    dump only       `extra` int NOT NULL' : 'None: every table, column and key matches.')
            ->assertExitCode($exitCode);
    }
}
