<?php declare(strict_types=1);

use Numerimondes\Offerings\Catalog\OfferingCatalog;
use Numerimondes\Offerings\Persistence\OfferingStore;
use Numerimondes\Offerings\Persistence\QuoteStore;

$root = dirname(__DIR__, 2);
$database = sys_get_temp_dir().'/nm-explicit-catalogue-'.bin2hex(random_bytes(6)).'.sqlite';
putenv('NM_OFFERINGS_DATABASE='.$database);
require $root.'/internal/dependencies/autoload.php';
require __DIR__.'/support/initialize_schema.php';

try {
    try {
        OfferingCatalog::all();
        throw new RuntimeException('A public catalogue read silently initialized a new database.');
    } catch (RuntimeException $error) {
        if (!str_contains($error->getMessage(), './platform migrate:run')) throw $error;
    }
    if (is_file($database)) throw new RuntimeException('A catalogue read created a database file.');
    initializeNumerimondesSchema($database, $root);
    $store = new OfferingStore();
    if ($store->current('published') !== null) throw new RuntimeException('A fresh database unexpectedly contained a publication.');
    try {
        OfferingCatalog::all();
        throw new RuntimeException('A public catalogue read silently initialized a new database.');
    } catch (RuntimeException $error) {
        if (!str_contains($error->getMessage(), 'No published catalogue exists')) throw $error;
    }
    if ($store->current('published') !== null) throw new RuntimeException('A failed catalogue read wrote a publication.');
    if ($store->current('published') !== null) throw new RuntimeException('Schema initialization published catalog content without an explicit database snapshot.');
    echo "Explicit catalogue initialization checks passed.\n";
} finally {
    putenv('NM_OFFERINGS_DATABASE');
    foreach ([$database, $database.'-wal', $database.'-shm'] as $file) if (is_file($file)) @unlink($file);
}
