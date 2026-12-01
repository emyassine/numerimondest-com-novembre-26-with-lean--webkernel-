<?php declare(strict_types=1);

$root = dirname(__DIR__, 2);
$directory = sys_get_temp_dir().'/nm-webkernel-migrations-'.bin2hex(random_bytes(6));
if (!mkdir($directory, 0700, true)) throw new RuntimeException('Cannot create the temporary migration test directory.');
$database = $directory.'/offerings.sqlite';

$run = static function () use ($root, $database): array {
    $environment = getenv();
    $environment['APP_ENV'] = 'testing';
    $environment['NM_OFFERINGS_DATABASE'] = $database;
    $process = proc_open([PHP_BINARY, $root.'/platform', 'migrate:run'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $environment);
    if (!is_resource($process)) throw new RuntimeException('Could not start the Webkernel migration command.');
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    return [proc_close($process), (string) $stdout, (string) $stderr];
};

try {
    [$firstStatus, $firstOutput, $firstError] = $run();
    if ($firstStatus !== 0 || !str_contains($firstOutput, 'migrated 202612010001_create_offerings_and_quotes')) {
        throw new RuntimeException('Webkernel did not apply the package schema migration: '.trim($firstOutput.' '.$firstError));
    }
    [$secondStatus, $secondOutput, $secondError] = $run();
    if ($secondStatus !== 0 || !str_contains($secondOutput, 'nothing to migrate')) {
        throw new RuntimeException('Webkernel did not skip an already-applied migration: '.trim($secondOutput.' '.$secondError));
    }

    $pdo = new PDO('sqlite:'.$database, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $migrations = $pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
    if ($migrations !== ['202612010001_create_offerings_and_quotes']) {
        throw new RuntimeException('Migration tracking did not persist exactly one applied migration.');
    }
    foreach (['offering_revisions', 'offering_publication_history', 'quote_snapshots', 'quote_settlements'] as $table) {
        $statement = $pdo->prepare('SELECT 1 FROM sqlite_master WHERE type = :type AND name = :name');
        $statement->execute(['type' => 'table', 'name' => $table]);
        if ($statement->fetchColumn() === false) throw new RuntimeException('Migration did not create '.$table.'.');
    }
    $index = $pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'index' AND name = 'one_published_offerings'")->fetchColumn();
    if ($index === false) throw new RuntimeException('Migration did not create the single-published-revision index.');
    $pdo = null;
    echo "Webkernel package migrations, config merge, and idempotency passed.\n";
} finally {
    foreach (glob($directory.'/*') ?: [] as $path) if (is_file($path)) unlink($path);
    rmdir($directory);
}
