<?php declare(strict_types=1);

use Webkernel\Database\Database;
use Webkernel\Database\Migrator;

function initializeNumerimondesSchema(string $path, string $projectRoot): void
{
    require_once $projectRoot.'/internal/dependencies/autoload.php';
    $directory = dirname($path);
    if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
        throw new RuntimeException('Cannot create test database directory.');
    }
    Database::use(new PDO('sqlite:'.$path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]));
    try {
        (new Migrator())->run([$projectRoot.'/packages/numerimondes-offerings/database/migrations']);
    } finally {
        Database::flush();
    }
}
