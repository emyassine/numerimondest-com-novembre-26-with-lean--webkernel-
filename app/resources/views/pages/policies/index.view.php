<x-studio::page
    title="Policies — Numerimondes"
    description="Browse published policies describing Numerimondes services and client engagements."
>
    <style>
        .nm-policies-index { max-width:1120px; margin-inline:auto; padding:0 28px 100px; }
        .nm-policies-index .nm-hero { gap:0; padding-block:clamp(7rem,13vh,9rem) 3rem; }
        .nm-policies-index .nm-hero__copy { gap:.75rem; }
        .nm-policies-index__list { display:grid; }
        .nm-policies-index__related { margin-top:1.5rem; }
        @media(max-width:700px) {
            .nm-policies-index { padding:0 20px 64px; }
            .nm-policies-index .nm-hero { padding-block:6.5rem 2rem; }
        }
    </style>

    <main class="nm-page nm-policies-index">
        <x-studio::hero>
            <x-slot name="eyebrow"><x-text tag="eyebrow">Numerimondes</x-text></x-slot>
            <x-slot name="header"><x-text tag="h1-display">Policies</x-text></x-slot>
            <x-slot name="description"><x-text tag="p-muted">Published policies explain our service scope, pricing and working commitments.</x-text></x-slot>
        </x-studio::hero>

        @php
            $policyDocuments = [
                [
                    'title' => 'Pricing and Engagement Policy',
                    'description' => 'How we scope work, set fees, structure payments and provide currency references.',
                    'path' => 'policies/pricing-policy',
                    'icon' => 'file-text',
                ],
            ];
        @endphp
        <x-webkernel-platform::section
            :compact="true"
            heading="Current policies"
            description="These published policies apply alongside the written proposal or agreement for each engagement."
            icon="heroicon-o-scale"
        >
            <div class="nm-policies-index__list">
                @foreach ($policyDocuments as $document)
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
        <div class="nm-policies-index__related">
            <x-studio::card-item
                :href="simple_site('studio', 'legal')"
                icon="scale"
                title="Legal documents"
                description="Privacy notices and other legal information."
                icon-color="gray"
            />
        </div>
    </main>
</x-studio::page>
