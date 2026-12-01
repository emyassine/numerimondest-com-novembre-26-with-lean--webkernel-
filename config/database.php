<?php declare(strict_types=1);

$packagePath = Composer\InstalledVersions::getInstallPath('numerimondes/offerings');
if (!is_string($packagePath)) {
    throw new RuntimeException('The Numerimondes Offerings package is not installed.');
}
$packageConfig = require $packagePath.'/config/database.php';
if (!is_array($packageConfig)) {
    throw new RuntimeException('The Numerimondes Offerings database configuration is invalid.');
}

return array_replace_recursive($packageConfig, [
    'migrations' => [
        'application' => base_path('app/database/migrations'),
    ],
]);
