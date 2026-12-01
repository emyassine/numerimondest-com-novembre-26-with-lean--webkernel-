<?php declare(strict_types=1);

return [
    'default' => 'offerings',
    'connections' => [
        'offerings' => [
            'driver' => 'sqlite',
            'database' => 'storage/databases/offerings.sqlite',
            'database_env' => 'NM_OFFERINGS_DATABASE',
            'allow_absolute_path' => true,
            'journal_mode' => 'WAL',
        ],
    ],
    'migrations' => [
        'numerimondes-offerings' => dirname(__DIR__).'/database/migrations',
    ],
];
