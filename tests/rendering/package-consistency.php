<?php declare(strict_types=1);
$root = dirname(__DIR__, 2);
$source = dirname($root).'/webkernel/packages';
$failures = [];
foreach (['http-runtime/src/Http.php','service-provider/src/Deployment/DeploymentLock.php'] as $relative) {
    if (hash_file('sha256', $source.'/'.$relative) !== hash_file('sha256', $root.'/webkernel/packages/'.$relative)) $failures[] = $relative;
}
if ($failures) { fwrite(STDERR, 'Package source mismatch: '.implode(', ', $failures)."\n"); exit(1); }
echo "PASS runtime package byte equality\n";
