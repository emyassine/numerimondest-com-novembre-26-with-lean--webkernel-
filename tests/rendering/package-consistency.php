<?php declare(strict_types=1);
$root = dirname(__DIR__, 2);
require $root.'/internal/dependencies/autoload.php';
$packages = [
    'webkernel/http-runtime' => 'http-runtime',
    'webkernel/service-provider' => 'service-provider',
    'webkernel/simple-site' => 'simple-site',
    'webkernel/view' => 'view',
    'webkernel/commands' => 'commands',
    'webkernel/filesystem' => 'filesystem',
];
$failures = [];
foreach ($packages as $name => $directory) {
    $source = realpath($root.'/webkernel/packages/'.$directory);
    $installed = realpath(Composer\InstalledVersions::getInstallPath($name) ?: '');
    if ($source === false || $installed !== $source) $failures[] = $name.' is not shipped from the reviewed package tree';
}
if ($failures) { fwrite(STDERR, implode("\n", $failures)."\n"); exit(1); }
echo "PASS Composer ships runtime packages from the reviewed webkernel/packages tree\n";
