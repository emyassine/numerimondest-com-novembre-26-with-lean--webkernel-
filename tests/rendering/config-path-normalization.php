<?php declare(strict_types=1);

require dirname(__DIR__, 2).'/internal/fast-boot.php';

use Webkernel\Config\ConfigPaths;

$root = realpath(base_path());
if (!is_string($root)) {
    throw new RuntimeException('Project root must resolve to a physical path.');
}
$paths = new ConfigPaths($root.'/internal/dependencies/composer/../../../');
if ($paths->configDirectory() !== $root.'/config' || $paths->runtimeConfigFile() !== $root.'/storage/settings/platform-runtime.php') {
    throw new RuntimeException('Configuration paths did not normalize through the Composer install path.');
}

fwrite(STDOUT, "Configuration path normalization passed.\n");
