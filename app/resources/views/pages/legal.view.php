@php
    $legalGroups = [
        [
            'id' => 'privacy-and-browser-choices',
            'heading' => 'Privacy and browser choices',
            'description' => 'Understand website data handling and manage preferences saved in this browser.',
            'documents' => [
                ['title' => 'Privacy Policy', 'description' => 'Privacy and data handling on the public Numerimondes website.', 'path' => 'legal/privacy', 'icon' => 'shield-check'],
                ['title' => 'Cookie and accessibility settings', 'description' => 'Review site storage and adjust text size, contrast and motion.', 'path' => 'settings', 'icon' => 'sliders-horizontal'],
            ],
        ],
        [
            'id' => 'client-work-and-commercial-policies',
            'heading' => 'Client work and commercial policies',
            'description' => 'Review how we scope services, set fees and structure client engagements.',
            'documents' => [
                ['title' => 'Pricing and Engagement Policy', 'description' => 'How we scope work, set fees, structure payments and provide currency references.', 'path' => 'policies/pricing-policy', 'icon' => 'file-text'],
                ['title' => 'Browse all policies', 'description' => 'See the published policies and the collection as it grows.', 'path' => 'policies', 'icon' => 'scale'],
            ],
        ],
    ];
@endphp

<x-studio::page.legal-pages
    title="Legal Documents and Policies — Numerimondes"
    description="Browse Numerimondes privacy notices, website settings and service policies."
    heading="Legal documents and policies"
    summary="Find the notices and policies that explain how this website works and how we work with clients."
    :groups="$legalGroups"
/>
