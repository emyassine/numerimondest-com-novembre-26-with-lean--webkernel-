<?php declare(strict_types=1);

$configuredDatabase = getenv('NM_OFFERINGS_DATABASE');
$databasePath = is_string($configuredDatabase) && trim($configuredDatabase) !== ''
    ? trim($configuredDatabase)
    : 'storage/databases/offerings.sqlite';
$offeringsPackagePath = Composer\InstalledVersions::getInstallPath('numerimondes/offerings');
if (!is_string($offeringsPackagePath)) {
    throw new RuntimeException('The Numerimondes Offerings package is not installed.');
}

return [
    'default' => 'offerings',
    'connections' => [
        'offerings' => [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'allow_absolute_path' => str_starts_with($databasePath, '/'),
            'journal_mode' => 'WAL',
        ],
    ],
    'migrations' => [base_path('app/database/migrations'), $offeringsPackagePath.'/database/migrations'],
];
