@php
    $about = [
        'intro' => 'Numerimondes is an independent consulting and solutions company based in Casablanca, Morocco. We connect business insight, technology and specialist expertise to explore opportunities, improve operations and turn ideas into practical projects.',
        'about' => 'Numerimondes SARL AU works with business owners, executives and operational leaders who face a specific challenge or opportunity. Each engagement starts with an agreed objective and a clear scope. Our founder leads qualification, solution direction and delivery coordination, bringing in developers, consultants, operators and specialist partners when the work requires them. We remain accountable for the work we undertake.',
        'team' => [
            [
                'name' => 'Yassine El Moumen',
                'role' => 'Founder and Managing Director',
                'bio' => 'His experience brings together operational management, project delivery, training, consulting and software engineering. Research into technology, markets and how organizations work informs a practical approach grounded in business realities.',
                'images' => [
                    ['src' => 'about/yassine-el-moumen-founder-portrait-casablanca.jpg', 'alt' => 'Portrait of Yassine El Moumen, founder of Numerimondes, wearing a black shirt', 'width' => 4928, 'height' => 3264],
                ],
            ],
        ],
        'profile' => [
            'positioning' => 'Founder-led. Delivered by a dedicated team shaped around your goals.',
            'technical_skills' => [
                ['Programming', 'Rust, PHP, Go, Bash, SQL'],
                ['Databases', 'SQLite, PostgreSQL, ClickHouse, MySQL, MariaDB, MongoDB'],
                ['Environments', 'Linux (Debian and Arch), Node.js, self-hosted and air-gapped architectures'],
                ['Markup and styling', 'HTML, XML, CSS, Markdown, LaTeX, SVG'],
                ['Tools and industrialization', 'Git, VitePress, Rsync, automation CLI, CI/CD'],
            ],
            'operational_experience' => [
                ['Operations and quality', 'Call-center project management, quality monitoring, training, recruitment, crisis management and debt recovery (Club Med / Thomas Cook).'],
                ['Training', 'Implementation of online training programs.'],
                ['Digital transformation', 'Business support, search engine optimization (SEO) and web development.'],
                ['Dossier structuring', 'Training engineering, public tender responses for Sidi Bou Othmane projects, and pitch decks for fundraising in hospitality and green hydrogen.'],
                ['Management control', 'Business intelligence work including real-time fraud detection in external BPO training centers, and optimizing mission dispatch for a fleet of more than 150 trainers.'],
                ['Engineering', 'Software engineering training; design of Webkernel, a sovereign application platform; and server administration.'],
            ],
            'background' => [
                ['Education', 'Law studies at Université Ibn Zohr; bachelor’s degree not completed.'],
                ['Distinction', 'First Prize in Oratory, HEM Casablanca, 2018.'],
                ['Working languages', 'French, English, Arabic, Darija and written Spanish and Italian.'],
            ],
            'interests' => 'Outside work, Yassine writes short stories and essays, reads poetry and books, and enjoys cycling alone. He also values meaningful conversations, discovering how things work and solving problems.',
        ],
    ];

    $resolveAssets = static function (&$value) use (&$resolveAssets): void {
        if (is_array($value)) {
            foreach ($value as &$item) {
                $resolveAssets($item);
            }
            unset($item);
            return;
        }

        if (is_string($value) && preg_match('/\.(?:webp|svg|jpe?g|png)$/D', $value) === 1) {
            $value = simple_site('studio', $value);
        }
    };

    $resolveAssets($about);
    unset($resolveAssets);
@endphp

<x-studio::page
    :page-width="['desktop' => '1200px']"
    title="About — Numerimondes"
    description="Founder-led consulting and solutions delivered by small specialist teams in Casablanca, Morocco."
>
    <style>
        .nm-about-intro.nm-hero {
            height:82vh;
            height:min(82svh,900px);
            min-height: 600px;
            padding:0;
            display:flex;
            justify-content:center;
            align-items:center;
            color: #fffcf3;
            background-color: #222;
            position:relative;
            overflow:hidden;
        }
        .nm-about-intro .nm-hero__header { position:relative; z-index:2; width:100%; max-width:1200px; margin-inline:auto; padding:90px max(var(--studio-page-gutter,50px),calc((100vw - var(--studio-page-width-desktop,1200px))/2)) 60px; }
        .nm-about-intro .nm-hero__copy { max-width:550px; gap:30px; }
        .nm-about-intro .nm-hero__description { margin:0; }
        .nm-about-intro .nm-hero__after { position:absolute; z-index:1; inset:0; margin:0; }
        .nm-about-intro .nm-hero__after::after { content:""; position:absolute; z-index:1; inset:0; background:linear-gradient(90deg,rgba(0,0,0,.72),rgba(0,0,0,.42) 48%,rgba(0,0,0,.05)); pointer-events:none; }
        .nm-about-intro .nm-hero__after > .nm-imagen.nm-about-hero { position:absolute; inset:0; height:100%; }
        .nm-about-hero .nm-imagen__image { object-position:center 28%; }
        @media (max-width: 700px) {
            .nm-about-intro.nm-hero { height:76vh; height:76svh; min-height:500px; padding:0; align-items:flex-start; }
            .nm-about-intro .nm-hero__header { padding:85px var(--studio-page-gutter,20px) 45px; }
            .nm-about-intro .nm-hero__copy { max-width:12.49rem; gap:30px; }
            .nm-about-intro .nm-hero__after::after { background:linear-gradient(90deg,rgba(0,0,0,.72),rgba(0,0,0,.4)); }
        }
    </style>
    <main class="nm-page nm-about-page">
        <x-hero class="nm-about-intro bleed-page" data-srs-header-tone="light">
            <x-slot name="eyebrow"><x-text tag="eyebrow-inverse">About Numerimondes</x-text></x-slot>
            <x-slot name="header"><x-text tag="h1-inverse">Business insight.<br>Technology. Specialist teams.</x-text></x-slot>
            <x-slot name="description"><x-text tag="lead-inverse">{{ $about['intro'] }}</x-text></x-slot>
            <x-slot name="actions">
                <x-webkernel-platform::button tag="a" :href="simple_site('studio', 'contact')" color="primary">Discuss a mandate <span aria-hidden="true">→</span></x-webkernel-platform::button>
                <x-webkernel-platform::button tag="a" :href="simple_site('studio', 'services')" color="gray" outlined>Explore services <span aria-hidden="true">→</span></x-webkernel-platform::button>
            </x-slot>
            <x-studio::imagen :images="[['src' => simple_site('studio', 'services/img/operations-team.jpg'), 'alt' => 'A specialist team working together around a table', 'width' => 1200, 'height' => 800]]" storage-key="about-hero" :decorative="true" :priority="true" class="nm-about-hero" />
        </x-hero>

        <section class="nm-about-section">
            <div>
                <x-text tag="h2">Built around the mission</x-text>
            </div>
            <div>
                <x-text tag="p" class="bigger">{{ $about['about'] }}</x-text>
            </div>
        </section>

        <section class="nm-about-section">
            <div>
                <x-text tag="h2">Clear aims. Project-specific outcomes.</x-text>
            </div>
            <div>
                <x-text tag="p" class="bigger">Expected benefits are assessed for each engagement. Specific results depend on the project and its implementation; examples and visuals on this site are illustrative unless explicitly identified otherwise.</x-text>
            </div>
        </section>

        <style>
            .nm-about-page .nm-team { padding:0 0 70px; }
            .nm-founder-profile { min-width:0; }
            .nm-founder-profile h2 { margin:0 0 2rem; }
            .nm-founder-portrait { display:block; width:100%; aspect-ratio:1; background:#f1f5f9; object-fit:cover; object-position:center 35%; }
            .nm-founder-profile h3 { margin:20px 0 7px; font:400 26px/1.2 Romie, Georgia, serif; letter-spacing:normal; text-transform:none; }
            .nm-founder-details { min-width:0; display:grid; gap:14px; }
            .nm-founder-section.fi-collapsed > .fi-section-content-ctn { display:none; }
            .nm-founder-section .fi-section-header-heading { font-size:11px; line-height:1.4; }
            .nm-founder-section .fi-section-content-ctn > .fi-section-content,
            .nm-founder-section .fi-section-content,
            .nm-founder-section .nm-founder-facts,
            .nm-founder-section .nm-founder-fact { font-size:13px; line-height:1.45; }
            .nm-founder-section .fi-section-header-text-ctn { margin-top:.35rem; }
            .nm-founder-facts { display:grid; }
            .nm-founder-fact { display:grid; grid-template-columns:minmax(125px,.36fr) minmax(0,1fr); gap:18px; padding:8px 0; border-bottom:1px solid var(--border-default,var(--nm-line)); }
            .nm-founder-fact:first-child { padding-top:0; }
            .nm-founder-fact:last-child { padding-bottom:0; border-bottom:0; }
            .nm-founder-fact dt { font:inherit; font-weight:600; }
            .nm-founder-fact dd { margin:0; }
            @media (max-width:700px) {
                .nm-about-page .nm-team { padding:0 0 50px; }
                .nm-founder-profile h3 { font-size:24px; }
                .nm-founder-fact { grid-template-columns:minmax(100px,.38fr) minmax(0,1fr); gap:12px; }
            }
        </style>
        <section class="nm-about-section nm-team">
            <div>
                @foreach ($about['team'] as $person)
                    <article class="nm-founder-profile">
                      <x-text tag="h2-silky">Founder</x-text>
                      <x-text tag="h2-italic">Founder</x-text>
                      <x-text tag="h2-ui">Founder</x-text>
                      <x-text tag="h2-label">Founder</x-text>
                      <x-text tag="h2-hero">Founder</x-text>
                      <x-text tag="h2-display">Founder</x-text>
                      <x-text tag="h2-section">Founder</x-text>
                      <x-text tag="h2-compact">Founder</x-text>
                      <x-text tag="h2-muted">Founder</x-text>
                      <x-text tag="h2-active">Founder</x-text>
                      <x-text tag="h2-accent">Founder</x-text>
                      <x-text tag="h2-inverse">Founder</x-text>
                      <x-text tag="h2-center">Founder</x-text>
                      <x-text tag="h2-measure">Founder</x-text>
                      <x-text tag="h2-spaced">Founder</x-text>
                      <img
                            class="nm-founder-portrait"
                            src="{{ $person['images'][0]['src'] }}"
                            alt="{{ $person['images'][0]['alt'] }}"
                            width="{{ $person['images'][0]['width'] }}"
                            height="{{ $person['images'][0]['height'] }}"
                            loading="lazy"
                            decoding="async"
                        >
                        <x-text tag="h3">{{ $person['name'] }}</x-text>
                         <x-text tag="p" class="bigger secondary-text uppercase">{{ $person['role'] }}</x-text>
                         <x-text tag="p" class="bigger mt-4">{{ $person['bio'] }}</x-text>
                        <x-text tag="p" class="bigger secondary-text">{{ $about['profile']['positioning'] }}</x-text>
                    </article>
                @endforeach
            </div>
            <div class="nm-founder-details" aria-label="Yassine El Moumen's experience and background">
                <x-webkernel-platform::section heading="Technical skills" icon="heroicon-o-code-bracket" :collapsed="true" :compact="true" class="nm-founder-section">
                    <dl class="nm-founder-facts">
                        @foreach ($about['profile']['technical_skills'] as $skill)
                            <div class="nm-founder-fact"><dt>{{ $skill[0] }}</dt><dd>{{ $skill[1] }}</dd></div>
                        @endforeach
                    </dl>
                </x-webkernel-platform::section>
                <x-webkernel-platform::section heading="Operational experience and expertise" icon="heroicon-o-briefcase" :collapsed="true" :compact="true" class="nm-founder-section">
                    <dl class="nm-founder-facts">
                        @foreach ($about['profile']['operational_experience'] as $experience)
                            <div class="nm-founder-fact"><dt>{{ $experience[0] }}</dt><dd>{{ $experience[1] }}</dd></div>
                        @endforeach
                    </dl>
                </x-webkernel-platform::section>
                <x-webkernel-platform::section heading="Background and languages" icon="heroicon-o-academic-cap" :collapsed="true" :compact="true" class="nm-founder-section">
                    <dl class="nm-founder-facts">
                        @foreach ($about['profile']['background'] as $item)
                            <div class="nm-founder-fact"><dt>{{ $item[0] }}</dt><dd>{{ $item[1] }}</dd></div>
                        @endforeach
                    </dl>
                </x-webkernel-platform::section>
                <x-webkernel-platform::section heading="Outside work" icon="heroicon-o-heart" :collapsed="true" :compact="true" class="nm-founder-section">
                     <x-text tag="p" class="bigger">{{ $about['profile']['interests'] }}</x-text>
                </x-webkernel-platform::section>
            </div>
        </section>
    </main>
</x-studio::page>
