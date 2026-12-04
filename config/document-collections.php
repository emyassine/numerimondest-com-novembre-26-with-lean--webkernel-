<?php declare(strict_types=1);
return [
    'legal' => [
        'site' => 'studio',
        'root' => base_path('app/resources/views/content'),
        'documents_config' => 'legal-documents.documents',
        'locales' => ['en'],
        'fallback' => 'en',
        'prefix' => '',
        'storage_budget_bytes' => 67108864,
        'max_ttl_seconds' => 604800,
        'tokens' => [
            '[[company_name]]' => 'nm-studio.company.name',
            '[[company_location]]' => 'nm-studio.company.location',
            '[[company_phone]]' => 'nm-studio.contact.phone.display',
        ],
    ],
];
