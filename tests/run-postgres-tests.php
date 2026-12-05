<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';

Dotenv\Dotenv::createMutable(dirname(__DIR__))->safeLoad();

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$connection = DB::connection();

if ($connection->getDriverName() !== 'pgsql' || $connection->getDatabaseName() !== 'kicf_development') {
    fwrite(STDERR, "PostgreSQL tests require the pgsql connection to kicf_development from .env.\n");
    exit(2);
}

$schema = 'ecomerce_test_'.bin2hex(random_bytes(6));
$existingSchema = $connection->selectOne(
    'SELECT 1 FROM pg_namespace WHERE nspname = ?',
    [$schema],
);

if ($existingSchema !== null) {
    throw new RuntimeException('Generated PostgreSQL test schema already exists.');
}

$connection->statement('CREATE SCHEMA "'.$schema.'"');
$schemaCreated = true;
$exitCode = 1;

try {
    $config = $connection->getConfig();
    $environment = [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'pgsql',
        'DB_DATABASE' => (string) $connection->getDatabaseName(),
        'DB_HOST' => (string) ($config['host'] ?? ''),
        'DB_PORT' => (string) ($config['port'] ?? ''),
        'DB_USERNAME' => (string) ($config['username'] ?? ''),
        'DB_PASSWORD' => (string) ($config['password'] ?? ''),
        'DB_URL' => (string) ($config['url'] ?? ''),
        'DB_CHARSET' => (string) ($config['charset'] ?? 'utf8'),
        'DB_SSLMODE' => (string) ($config['sslmode'] ?? 'prefer'),
        'DB_SEARCH_PATH' => $schema,
    ];
    $command = array_merge(
        [
            PHP_BINARY,
            base_path('vendor/phpunit/phpunit/phpunit'),
            '--configuration',
            base_path('phpunit.pgsql.xml'),
            '--do-not-cache-result',
        ],
        array_slice($argv, 1),
    );
    $process = new Process($command, base_path(), $environment);
    $process->setTimeout(300);
    $exitCode = $process->run();

    fwrite(STDOUT, $process->getOutput());
    if ($process->getErrorOutput() !== '') {
        fwrite(STDERR, $process->getErrorOutput());
    }
} finally {
    if ($schemaCreated) {
        $connection->statement('DROP SCHEMA "'.$schema.'" CASCADE');
        fwrite(STDOUT, "Removed temporary PostgreSQL schema {$schema}.\n");
    }
}

exit($exitCode);
