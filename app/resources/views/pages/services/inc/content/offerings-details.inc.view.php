@props([
    'grid',
    'revenueForce',
    'modules',
    'playbooks',
])

<style>
.nm-offerings-detail-section { margin-top:2rem; }
</style>
<x-webkernel-platform::section id="revenue-force" heading="Revenue Force · Owner-led businesses">
    <x-text tag="h2">Hire the salesperson. Install the system. Manage the rhythm.</x-text>
    <x-text tag="p">You carry the salary. We recruit, equip and supervise, so the sales function runs without becoming a second job for the owner.</x-text>
    <div {{ $grid }}>
        <x-webkernel-platform::card compact>
            <x-webkernel-platform::badge color="gray" size="sm">Step 1 · Recruit</x-webkernel-platform::badge>
            <x-text tag="h3">Salesperson selection</x-text>
            <x-text tag="p">Sourcing, live sales simulations and selection of a field or inside salesperson, through The Best Recruit.</x-text>
            <x-text tag="p">{{ $revenueForce['recruitment_price']['display'] ?? '46% of monthly salary' }} · due on signature of the hire</x-text>
        </x-webkernel-platform::card>
        <x-webkernel-platform::card compact>
            <x-webkernel-platform::badge color="gray" size="sm">Step 2 · Equip</x-webkernel-platform::badge>
            <x-text tag="h3">CRM, scripts and qualified files</x-text>
            <x-text tag="p">A configured CRM, qualified prospect files, the sales narrative and a tracking grid.</x-text>
            <x-text tag="p">{{ $revenueForce['setup_price']['display'] ?? '' }}</x-text>
        </x-webkernel-platform::card>
        <x-webkernel-platform::card compact>
            <x-webkernel-platform::badge color="gray" size="sm">Step 3 · Supervise</x-webkernel-platform::badge>
            <x-text tag="h3">Weekly commercial direction</x-text>
            <x-text tag="p">A partner reviews calls and KPIs each week, coaches the salesperson and reports to the owner.</x-text>
            <x-text tag="p">{{ $revenueForce['monthly_price']['display'] ?? '' }}</x-text>
        </x-webkernel-platform::card>
    </div>
    @if ($revenueForce !== [])
        <x-studio::shortlist-button :service="$revenueForce" :return_to="'/services'" />
    @endif
</x-webkernel-platform::section>

<x-webkernel-platform::section id="modules" heading="Vertical Software · Early Access" class="nm-offerings-detail-section">
    <x-text tag="h2">One software engine, deployed sector by sector.</x-text>
    <x-text tag="p">Per-establishment monthly subscription, plus onboarding and data import. Join the waitlist: we prioritise the sectors that respond first.</x-text>
    <div {{ $grid }}>
        @foreach ($modules as $module)
            <x-webkernel-platform::card compact>
                <x-webkernel-platform::badge color="success" size="sm">Waitlist open · Early access</x-webkernel-platform::badge>
                <x-text tag="h3">{{ $module['name'] }}</x-text>
                <x-text tag="p">{{ $module['scope'] }}</x-text>
                <x-text tag="p">Onboarding and data import: {{ $module['onboarding_price_display'] }}</x-text>
                <x-text tag="p"><strong>From {{ $module['price_display'] }}</strong></x-text>
                <x-studio::shortlist-button :service="$module" :compact="true" />
            </x-webkernel-platform::card>
        @endforeach
    </div>
</x-webkernel-platform::section>

<x-webkernel-platform::section id="playbooks" heading="Executive Playbooks" class="nm-offerings-detail-section">
    <x-text tag="h2">Keep control of the method. Delegate execution when you choose.</x-text>
    <x-text tag="p">Each Playbook transfers a complete operating architecture (processes, decision grids, selection criteria, scripts and technical structure) with a working session with a partner. If you commission full execution within 30 days, the Playbook fee is credited in full.</x-text>
    <div {{ $grid }}>
        @foreach ($playbooks as $playbook)
            <x-webkernel-platform::card compact>
                <x-webkernel-platform::badge color="warning" size="sm">Credited in full within 30 days</x-webkernel-platform::badge>
                <x-text tag="h3">{{ $playbook['name'] }}</x-text>
                <x-text tag="p">{{ $playbook['target'] }}</x-text>
                <x-text tag="p">{{ $playbook['deliverables'] }}</x-text>
                <x-text tag="p">Leads to: {{ $playbook['gateway'] }}</x-text>
                <x-text tag="p"><strong>{{ $playbook['price_display'] }}</strong></x-text>
                <x-studio::shortlist-button :service="$playbook" :compact="true" />
            </x-webkernel-platform::card>
        @endforeach
    </div>
</x-webkernel-platform::section>

