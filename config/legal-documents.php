<?php declare(strict_types=1);

return [
    'catalogues' => [
        'legal' => [
            'title' => 'Legal Documents and Policies — Numerimondes',
            'description' => 'Browse Numerimondes privacy notices, website settings and service policies.',
            'heading' => 'Legal documents and policies',
            'summary' => 'Find the notices and policies that explain how this website works and how we work with clients.',
            'groups' => [
                [
                    'id' => 'privacy-and-browser-choices',
                    'heading' => 'Privacy and browser choices',
                    'description' => 'Understand website data handling and manage preferences saved in this browser.',
                    'documents' => [
                        'legal/privacy',
                        'settings',
                    ],
                ],
                [
                    'id' => 'client-work-and-commercial-policies',
                    'heading' => 'Client work and commercial policies',
                    'description' => 'Review how we scope services, set fees and structure client engagements.',
                    'documents' => [
                        'policies/pricing-policy',
                        'policies',
                    ],
                ],
            ],
        ],
        'policies' => [
            'title' => 'Policies — Numerimondes',
            'description' => 'Browse published policies describing Numerimondes services and client engagements.',
            'heading' => 'Policies',
            'summary' => 'These published policies apply alongside the written proposal or agreement for each engagement.',
            'groups' => [
                [
                    'id' => 'current-policies',
                    'heading' => 'Current policies',
                    'description' => 'Published policies explain our service scope, pricing and working commitments.',
                    'documents' => [
                        'policies/pricing-policy',
                    ],
                ],
            ],
        ],
    ],
    'documents' => [
        'legal/privacy' => [
            'kind' => 'legal',
            'label' => 'Privacy Policy',
            'title' => 'Privacy Policy — Numerimondes',
            'description' => 'Privacy and data handling on the public Numerimondes website.',
            'icon' => 'shield-check',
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
            'card_description' => 'How we scope work, set fees, structure payments and provide currency references.',
            'icon' => 'file-text',
            'summary' => 'How we scope work, set fees, structure payments and provide currency references.',
            'eyebrow' => 'Published policy',
            'content' => 'policies/pricing-policy.en.md',
        ],
    ],
    'links' => [
        'settings' => [
            'title' => 'Cookie and accessibility settings',
            'description' => 'Review site storage and adjust text size, contrast and motion.',
            'icon' => 'sliders-horizontal',
        ],
        'policies' => [
            'title' => 'Browse all policies',
            'description' => 'See the published policies and the collection as it grows.',
            'icon' => 'scale',
        ],
    ],
];
