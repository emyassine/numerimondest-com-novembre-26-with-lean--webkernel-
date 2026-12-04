<?php declare(strict_types=1);
require dirname(__DIR__, 2).'/internal/dependencies/autoload.php';

use Webkernel\Commands\DeployCommand;

$root = sys_get_temp_dir().'/deploy-retention-'.bin2hex(random_bytes(6));
$active = str_repeat('a', 32);
$old = str_repeat('b', 32);
$recent = str_repeat('c', 32);
foreach ([$active, $old, $recent] as $generation) {
    mkdir($root.'/'.$generation.'/views', 0700, true);
    file_put_contents($root.'/'.$generation.'/views/marker', $generation);
}
touch($root.'/'.$old, time() - 4000000);
try {
    $method = new ReflectionMethod(DeployCommand::class, 'pruneGenerations');
    $method->setAccessible(true);
    $command = (new ReflectionClass(DeployCommand::class))->newInstanceWithoutConstructor();
    $method->invoke($command, $root, $active, time() - 2592000);
    if (!is_dir($root.'/'.$active) || !is_dir($root.'/'.$recent) || file_exists($root.'/'.$old)) {
        throw new RuntimeException('Generation retention removed an active/recent release or kept an expired release.');
    }
    echo "PASS deployment retention: active/recent generations retained, expired generation pruned\n";
} finally {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $entry) $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    rmdir($root);
}
