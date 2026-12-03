<x-studio::page
    title="Legal Documents and Policies — Numerimondes"
    description="Browse Numerimondes privacy notices, website settings and service policies."
>
    <style>
        .nm-legal-index { max-width:1120px; margin-inline:auto; padding:0 28px 100px; }
        .nm-legal-index .nm-hero { gap:0; padding-block:clamp(7rem,13vh,9rem) 3rem; }
        .nm-legal-index .nm-hero__copy { gap:.75rem; }
        .nm-legal-index__groups { display:grid; gap:1rem; }
        .nm-legal-index__group .fi-section-content { padding-block:.25rem; }
        .nm-legal-index__list { display:grid; }
        @media(max-width:700px) {
            .nm-legal-index { padding:0 20px 64px; }
            .nm-legal-index .nm-hero { padding-block:6.5rem 2rem; }
        }
    </style>

    <main class="nm-page nm-legal-index">
        <x-studio::hero>
            <x-slot name="eyebrow"><x-text tag="eyebrow">Numerimondes</x-text></x-slot>
            <x-slot name="header"><x-text tag="h1-display">Legal documents and policies</x-text></x-slot>
            <x-slot name="description"><x-text tag="p-muted">Find the notices and policies that explain how this website works and how we work with clients.</x-text></x-slot>
        </x-studio::hero>

        @php
            $legalGroups = [
                [
                    'heading' => 'Privacy and browser choices',
                    'description' => 'Understand website data handling and manage preferences saved in this browser.',
                    'icon' => 'heroicon-o-shield-check',
                    'documents' => [
                        ['title' => 'Privacy Policy', 'description' => 'Privacy and data handling on the public Numerimondes website.', 'path' => 'legal/privacy', 'icon' => 'shield-check'],
                        ['title' => 'Cookie and accessibility settings', 'description' => 'Review site storage and adjust text size, contrast and motion.', 'path' => 'settings', 'icon' => 'sliders-horizontal'],
                    ],
                ],
                [
                    'heading' => 'Client work and commercial policies',
                    'description' => 'Review the policy that describes our service scope, fees and engagement process.',
                    'icon' => 'heroicon-o-document-text',
                    'documents' => [
                        ['title' => 'Pricing and Engagement Policy', 'description' => 'How we scope work, set fees, structure payments and provide currency references.', 'path' => 'policies/pricing-policy', 'icon' => 'file-text'],
                        ['title' => 'Browse all policies', 'description' => 'See the current policies and the collection as it grows.', 'path' => 'policies', 'icon' => 'scale'],
                    ],
                ],
            ];
        @endphp
        <div class="nm-legal-index__groups">
            @foreach ($legalGroups as $group)
                @php $groupDocuments = $group['documents']; @endphp
                <x-webkernel-platform::section
                    class="nm-legal-index__group"
                    :compact="true"
                    :heading="$group['heading']"
                    :description="$group['description']"
                    :icon="$group['icon']"
                >
                    <div class="nm-legal-index__list">
                        @foreach ($groupDocuments as $document)
                            <x-studio::card-item
                                :href="simple_site('studio', $document['path'])"
                                :icon="$document['icon']"
                                :title="$document['title']"
                                :description="$document['description']"
                                icon-color="gray"
                            />
                        @endforeach
                    </div>
                </x-webkernel-platform::section>
            @endforeach
        </div>
    </main>
</x-studio::page>
