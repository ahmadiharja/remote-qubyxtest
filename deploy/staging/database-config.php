<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;

if ($argc !== 2) {
    exit(1);
}

try {
    $release = $argv[1];
    require $release.'/vendor/autoload.php';
    $app = require $release.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    $migrator = $app->make('migrator');
    if (!$migrator->repositoryExists()) {
        throw new RuntimeException('Migration history unavailable.');
    }
    $available = array_keys($migrator->getMigrationFiles([
        ...$migrator->paths(),
        $app->databasePath('migrations'),
    ]));
    $pending = count(array_diff($available, $migrator->getRepository()->getRan()));
    $connection = $app->make('db')->connection();
    $config = $connection->getConfig();
    $database = $config['database'] ?? '';
    if (!in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)
        || !preg_match('/\A[A-Za-z0-9_]+\z/', $database)) {
        throw new RuntimeException('Invalid staging database configuration.');
    }

    $client = "[client]\n";
    foreach (['username' => 'user', 'password' => 'password', 'host' => 'host', 'port' => 'port', 'unix_socket' => 'socket'] as $source => $name) {
        $value = $config[$source] ?? '';
        if ($value === '') {
            continue;
        }
        if (!is_scalar($value)) {
            throw new RuntimeException('Invalid staging database connection option.');
        }
        $escaped = strtr((string) $value, ["\\" => "\\\\", '"' => '\\"', "\n" => "\\n", "\r" => "\\r", "\t" => "\\t"]);
        $client .= $name.'="'.$escaped."\"\n";
    }
    echo $pending, "\n", $database, "\n", $client;
} catch (Throwable) {
    fwrite(STDERR, "Could not verify staging database configuration or migration history.\n");
    exit(1);
}
