<?php declare(strict_types=1);

return [
    'documents' => [
        'legal/privacy' => [
            'kind' => 'legal',
            'label' => 'Privacy Policy',
            'title' => 'Privacy Policy — Numerimondes',
            'description' => 'Privacy and data handling on the public Numerimondes website.',
            'summary' => 'How the public Numerimondes website handles information and browser storage.',
            'eyebrow' => 'Legal notice',
            'content' => 'legal/privacy.en.md',
            'company_tokens' => true,
        ],
        'policies/pricing-policy' => [
            'kind' => 'policy',
            'label' => 'Pricing and Engagement Policy',
            'title' => 'Pricing and Engagement Policy — Numerimondes',
            'description' => 'How Numerimondes scopes services, sets fees, structures payments and handles indicative currency conversions.',
            'summary' => 'How we scope work, set fees, structure payments and provide currency references.',
            'eyebrow' => 'Published policy',
            'content' => 'policies/pricing-policy.en.md',
        ],
    ],
];
