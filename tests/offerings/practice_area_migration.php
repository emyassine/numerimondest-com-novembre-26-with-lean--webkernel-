<?php declare(strict_types=1);

$root = dirname(__DIR__, 2);
$path = sys_get_temp_dir().'/nm-practice-area-migration-'.bin2hex(random_bytes(8)).'.sqlite';
putenv('NM_OFFERINGS_DATABASE='.$path);
require $root.'/internal/dependencies/autoload.php';

use Numerimondes\Offerings\Persistence\OfferingStore;

OfferingStore::initialize($path);
$source = (new OfferingStore($root.'/storage/databases/offerings.sqlite'))->current('published');
if (!is_array($source['catalogue'] ?? null)) throw new RuntimeException('The published catalogue fixture is unavailable.');
$catalogue = $source['catalogue'];
unset($catalogue['practice_areas']);
$store = new OfferingStore($path);
$store->saveDraft($catalogue, 'practice-area-migration-test-fixture');
$store->publish('practice-area-migration-test-fixture');

$command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($root.'/scripts/migrate-practice-areas.php').' 2>&1';
exec($command, $output, $status);
if ($status !== 0) throw new RuntimeException('Practice-area migration failed: '.implode("\n", $output));
$migrated = $store->current('published');
$areas = $migrated['catalogue']['practice_areas'] ?? null;
if (!is_array($areas) || count($areas) !== 6 || ($areas[0]['id'] ?? null) !== 'operations-advisory') {
    throw new RuntimeException('Practice-area migration did not publish all six areas.');
}
if (count($store->history()) !== 2) throw new RuntimeException('Practice-area migration did not preserve publication history.');
$backupPath = null;
foreach ($output as $line) {
    if (preg_match('/^Published practice-area catalogue revision [0-9]+; backup: (.+)$/', $line, $match) === 1) {
        $backupPath = $match[1];
    }
}

exec($command, $repeatOutput, $repeatStatus);
if ($repeatStatus !== 0 || count($store->history()) !== 2) {
    throw new RuntimeException('Practice-area migration is not idempotent.');
}

putenv('NM_OFFERINGS_DATABASE');
foreach ([$path, $path.'-wal', $path.'-shm'] as $file) if (is_file($file)) @unlink($file);
if (is_string($backupPath) && is_file($backupPath)) @unlink($backupPath);
echo "Practice-area data migration and idempotency passed.\n";
