@php
    $policyGroups = [
        [
            'id' => 'current-policies',
            'heading' => 'Current policies',
            'description' => 'Published policies explain our service scope, pricing and working commitments.',
            'documents' => [
                ['title' => 'Pricing and Engagement Policy', 'description' => 'How we scope work, set fees, structure payments and provide currency references.', 'path' => 'policies/pricing-policy', 'icon' => 'file-text'],
            ],
        ],
    ];
@endphp

<x-studio::page.legal-pages
    title="Policies — Numerimondes"
    description="Browse published policies describing Numerimondes services and client engagements."
    heading="Policies"
    summary="These published policies apply alongside the written proposal or agreement for each engagement."
    :groups="$policyGroups"
/>
