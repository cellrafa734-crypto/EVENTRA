<?php

namespace Tests\Unit;

use Database\Seeders\CategorySeeder;
use LogicException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ProductionSetupGuardsTest extends TestCase
{
    public function test_category_seeder_refuses_production_before_database_access(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        try {
            (new CategorySeeder())->run();
            $this->fail('CategorySeeder should refuse to run in production.');
        } catch (LogicException $exception) {
            $this->assertStringContainsString('disabled in production', $exception->getMessage());
        }
    }

    public function test_local_setup_guard_blocks_production_without_running_setup_actions(): void
    {
        $root = dirname(__DIR__, 2);
        $guard = $root.'/scripts/assert-local-environment.php';
        $process = new Process([PHP_BINARY, $guard], $root, ['APP_ENV' => 'production']);
        $process->run();

        $this->assertSame(1, $process->getExitCode());
        $this->assertStringContainsString('APP_ENV is production', $process->getErrorOutput());
        $this->assertStringContainsString('No install, migration, seeding, or key generation was run', $process->getErrorOutput());
    }

    public function test_setup_entry_points_check_environment_before_mutating_commands(): void
    {
        $root = dirname(__DIR__, 2);
        $batch = file_get_contents($root.'/setup.bat');
        $shell = file_get_contents($root.'/setup.sh');
        $composer = json_decode(file_get_contents($root.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertNotFalse($batch);
        $batchGuard = stripos($batch, 'php scripts/assert-local-environment.php');
        $batchComposer = stripos($batch, 'composer install');
        $batchKey = stripos($batch, 'key:generate');
        $this->assertNotFalse($batchGuard);
        $this->assertNotFalse($batchComposer);
        $this->assertNotFalse($batchKey);
        $this->assertLessThan($batchComposer, $batchGuard);
        $this->assertLessThan($batchKey, $batchGuard);

        $this->assertNotFalse($shell);
        $shellGuard = strpos($shell, 'php scripts/assert-local-environment.php');
        $shellComposer = strpos($shell, 'composer install');
        $shellKey = strpos($shell, 'key:generate');
        $this->assertNotFalse($shellGuard);
        $this->assertNotFalse($shellComposer);
        $this->assertNotFalse($shellKey);
        $this->assertLessThan($shellComposer, $shellGuard);
        $this->assertLessThan($shellKey, $shellGuard);

        $this->assertSame('@php scripts/assert-local-environment.php', $composer['scripts']['setup'][0]);
    }
}