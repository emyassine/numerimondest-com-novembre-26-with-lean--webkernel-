@props([
    'project' => [],
])

@php
use Numerimondes\Offerings\Content\ProjectCatalog;
use App\Studio\Presentation\ImagenPreloads;
    $coverSource = simple_site('studio', $project['cover']);
    ImagenPreloads::register($coverSource);
    $coverPath = base_path('app/resources/views/pages/'.$project['cover']);
    $coverDimensions = is_file($coverPath) ? @getimagesize($coverPath) : false;
    $coverDimensions = $coverDimensions ?: [1200, 800];
    $logoPath = base_path('app/resources/views/pages/'.($project['logo'] ?? ''));
    $logoSource = ! empty($project['logo']) ? simple_site('studio', $project['logo']) : null;
    if (is_string($logoSource)) {
        ImagenPreloads::register($logoSource);
    }
    $logoDimensions = ! empty($project['logo']) && is_file($logoPath) ? @getimagesize($logoPath) : false;
    if (! $logoDimensions && ! empty($project['logo']) && is_file($logoPath) && strtolower(pathinfo($logoPath, PATHINFO_EXTENSION)) === 'svg') {
        $logoContents = @file_get_contents($logoPath);
        if (is_string($logoContents) && preg_match('/viewBox=["\']\s*[\d.]+\s+[\d.]+\s+([\d.]+)\s+([\d.]+)/', $logoContents, $viewBox) === 1) {
            $logoDimensions = [(int) round((float) $viewBox[1] * 100), (int) round((float) $viewBox[2] * 100)];
        }
    }
    $logoDimensions = $logoDimensions ?: [260, 130];
@endphp

<x-studio::page
    :title="$project['name'].' — Numerimondes'"
    :description="$project['introduction']"
>
@once
<style>
.nm-project-detail-intro {
  width: min(100%, 1200px);
  margin: 0 auto;
  padding: 155px 0 70px;
  display: grid;
  grid-template-columns: minmax(220px, .8fr) minmax(0, 1.4fr);
  gap: 50px;
  align-items: center;
}

.nm-project-detail-identity { display: flex; flex-direction: column; align-items: flex-start; gap: 22px; }
.nm-project-detail-logo { display: block; width: min(100%, 260px); max-height: 130px; object-fit: contain; object-position: left center; }
.nm-project-detail-wordmark { margin: 0; color: var(--nm-ink); font: 500 clamp(24px, 3vw, 40px)/1.1 Romie, Georgia, serif; }

.nm-project-detail-meta {
  margin: 0;
  color: var(--nm-muted);
  font: 400 10px/1.5 var(--nm-body);
  letter-spacing: .12em;
  text-transform: uppercase;
}

.nm-project-detail-summary h1 {
  max-width: 800px;
  margin: 0 0 24px;
  font: 400 clamp(22px, 3vw, 42px)/1.35 var(--nm-title);
  letter-spacing: .12em;
  text-transform: uppercase;
}

.nm-project-detail-summary > p { max-width: 760px; margin: 0; font: 400 18px/1.45 var(--nm-body); }
.nm-project-detail-cover { margin: 0; }
.nm-project-detail-cover img { display: block; width: 100%; height: auto; max-height: 72vh; object-fit: cover; }

.nm-project-detail-sections { width: min(100%, 1200px); margin: 0 auto; padding: 40px 0 0; }

.nm-project-detail-section {
  padding: 45px 0;
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr);
  gap: 50px;
  border-bottom: 1px solid var(--nm-line);
}

.nm-project-detail-section h2,
.nm-project-detail-cta h2 {
  margin: 0;
  font: 400 16px/1.4 var(--nm-title);
  letter-spacing: .16em;
  text-transform: uppercase;
}

.nm-project-detail-copy { max-width: 760px; }

.nm-project-detail-copy p { margin: 0 0 18px; font: 400 17px/1.5 var(--nm-body); }
.nm-project-detail-copy li { margin: 0 0 18px; font: 400 17px/1.5 var(--nm-body); }

.nm-project-detail-copy p:last-child { margin-bottom: 0; }
.nm-project-detail-copy ul { margin: 0; padding: 0; list-style: none; }
.nm-project-detail-copy li { padding-left: 18px; position: relative; }
.nm-project-detail-copy li::before { content: '—'; position: absolute; left: 0; }
.nm-project-detail-copy .nm-project-detail-note { margin-top: 22px; color: var(--nm-muted); font-size: 14px; }

.nm-project-detail-cta {
  padding: 65px 0 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 30px;
}

.nm-project-detail-cta a {
  color: var(--primary-600);
  padding: 14px 18px;
  border: 1px solid var(--nm-line);
  border-radius: var(--radius-md);
  font: 400 11px/1.3 var(--nm-body);
  letter-spacing: .1em;
  text-decoration: none;
  text-transform: uppercase;
}

.nm-project-detail-cta-button {
  color: var(--primary-600);
  padding: 14px 18px;
  border: 1px solid var(--nm-line);
  border-radius: var(--radius-md);
  font: 400 11px/1.3 var(--nm-body);
  letter-spacing: .1em;
  text-transform: uppercase;
  cursor: pointer;
}

.nm-project-detail-cta a:hover { color: var(--nm-paper); background: var(--nm-ink); }
.nm-project-detail-cta-button:hover { color: var(--nm-paper); background: var(--nm-ink); }

.nm-projects { padding:0; display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr)); gap:12px; }
.nm-project { position:relative; min-width:0; height:70vh; min-height:480px; }
.nm-project::after { content:""; position:absolute; inset:0; background:linear-gradient(0deg,rgba(0,0,0,.48),transparent 58%); pointer-events:none; }
.nm-project-link { position:relative; width:100%; height:100%; padding:35px; display:flex; flex-direction:column; justify-content:flex-end; overflow:hidden; color:#fffcf3; text-decoration:none; }
.nm-project-image { position:absolute; inset:0; width:100%; height:100%; display:block; object-fit:cover; background:#ded9d1; transition:transform .5s ease; }
.nm-project-link:hover .nm-project-image { transform:scale(1.015); }
.nm-project-info { position:relative; z-index:1; width:min(100%,550px); display:flex; flex-direction:column; align-items:flex-start; gap:30px; }
.nm-project-info > div:first-child { display:flex; flex-direction:column; gap:30px; }
.nm-project-name { margin:0; font:400 16px/1.19 var(--nm-title); letter-spacing:.19em; text-transform:uppercase; }
.nm-project-description { max-width:550px; margin:0; font:400 18px/1.22 var(--nm-body); letter-spacing:.02em; }
.nm-project-tags { display:flex; flex-wrap:wrap; align-items:flex-start; gap:10px; }
.nm-project-tags span { min-height:28px; padding:8px 10px; display:inline-flex; align-items:center; justify-content:center; border-radius:999px; color:#fffcf3; background:rgba(145,142,133,.5); font:400 10px/1.2 var(--nm-body); letter-spacing:.12em; text-transform:uppercase; }
.nm-projects--related { padding:0; }
.nm-next-project { padding:80px 0 0; }
.nm-next-project > h2 { margin:0; padding:0 50px 30px; font:400 16px/1.19 var(--nm-title); letter-spacing:.19em; text-transform:uppercase; }

@media (max-width: 700px) {
  .nm-project-detail-intro { padding: 110px 0 45px; grid-template-columns: 1fr; gap: 32px; }
  .nm-project-detail-logo { max-width: 180px; max-height: 90px; }
  .nm-project-detail-summary h1 { font-size: 22px; }
  .nm-project-detail-summary > p { font-size: 15px; }
  .nm-project-detail-cover img { max-height: 55vh; }
  .nm-project-detail-cover figcaption { padding: 8px 20px 0; }
  .nm-project-detail-sections { padding: 25px 0 0; }
  .nm-project-detail-section { padding: 32px 0; grid-template-columns: 1fr; gap: 18px; }
  .nm-project-detail-section h2, .nm-project-detail-cta h2 { font-size: 12px; }
  .nm-project-detail-copy p, .nm-project-detail-copy li { font-size: 15px; }
  .nm-project-detail-cta { padding: 45px 0 0; align-items: flex-start; flex-direction: column; gap: 20px; }
  .nm-project { height:78vh; min-height:480px; }
  .nm-project-link { padding:25px 20px; }
  .nm-project-info { gap:25px; }
  .nm-project-name { font-size:12px; }
  .nm-project-description { font-size:15px; }
  .nm-project-tags { gap:7px; }
  .nm-project-tags span { min-height:25px; padding:7px 9px; font-size:8px; }
  .nm-next-project { padding-top:55px; }
  .nm-next-project > h2 { padding:0 20px 24px; font-size:12px; }
}
@media (prefers-reduced-motion:reduce) { .nm-project-image { transition:none; } }
</style>
@endonce


    <main class="nm-page nm-project-detail project--{{ $project['slug'] }}">
        <header class="nm-project-detail-intro">
            <div class="nm-project-detail-identity">
                @if (! empty($project['logo']))
                    <img
                        class="nm-project-detail-logo"
                        src="{{ $logoSource }}"
                        alt="{{ $project['logo_alt'] ?? $project['name'] }}"
                        width="{{ $logoDimensions[0] }}"
                        height="{{ $logoDimensions[1] }}"
                    >
                @else
                    <x-text tag="p" class="nm-project-detail-wordmark">{{ $project['name'] }}</x-text>
                @endif
                <x-text tag="p" class="nm-project-detail-meta">
                    {{ $project['category'] }} <span aria-hidden="true">·</span> {{ $project['status'] }}
                </x-text>
            </div>

            <div class="nm-project-detail-summary">
                <h1>{{ $project['headline'] }}</h1>
                <x-text tag="p">{{ $project['introduction'] }}</x-text>
            </div>
        </header>

        <figure class="nm-project-detail-cover bleed-page">
            <img
                src="{{ $coverSource }}"
                alt="{{ $project['cover_alt'] }}"
                width="{{ $coverDimensions[0] }}"
                height="{{ $coverDimensions[1] }}"
                fetchpriority="high"
            >
        </figure>
        <figcaption style="  padding: 20px 0px 0;
        color: var(--nm-muted);  font: 400 10px/1.4 var(--nm-body);">{{ $project['visual_note'] }}</figcaption>

        <div class="nm-project-detail-sections">
            @foreach ($project['sections'] as $section)
                <section class="nm-project-detail-section">
                    <h2>{{ $section['title'] }}</h2>

                    <div class="nm-project-detail-copy">
                        @foreach ($section['paragraphs'] ?? [] as $paragraph)
                            <x-text tag="p">{{ $paragraph }}</x-text>
                        @endforeach

                        @if (! empty($section['items']))
                            <ul>
                                @foreach ($section['items'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        @endif

                        @if (! empty($section['note']))
                            <x-text tag="p" class="nm-project-detail-note">{{ $section['note'] }}</x-text>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

        <section class="nm-project-detail-cta">
            <h2>Explore this with Numerimondes</h2>
            <form class="nm-inquiry-request-form" action="{{ simple_site('studio', 'service-inquiry/select') }}" method="post">
                @csrf
                @if (is_string($project['call_to_action']['service_slug'] ?? null))<input type="hidden" name="services[]" value="{{ $project['call_to_action']['service_slug'] }}">@endif
                <input type="hidden" name="projects[]" value="{{ $project['slug'] }}">
                <button type="submit" class="nm-project-detail-cta-button">{{ $project['call_to_action']['label'] }}</button>
            </form>
        </section>

        @php
            $allProjects = ProjectCatalog::all();
            $relatedProjects = array_filter(
                array_map(
                    static fn (string $slug): ?array => $allProjects[$slug] ?? null,
                    $project['related'] ?? [],
                ),
            );
        @endphp

        @if ($relatedProjects !== [])
            <section class="nm-next-project" aria-labelledby="nm-related-projects-title">
                <h2 id="nm-related-projects-title">Other projects</h2>

                <div class="nm-projects nm-projects--related" aria-label="Other projects">
                    @foreach ($relatedProjects as $relatedProject)
                        <article class="nm-project project--{{ $relatedProject['slug'] }}">
                            <a class="nm-project-link" href="{{ simple_site('studio', (($relatedProject['kind'] ?? 'initiative') === 'service' ? 'services/' : 'projects/').$relatedProject['slug']) }}">
                                <img class="nm-project-image" src="{{ simple_site('studio', $relatedProject['card_image']) }}" alt="{{ $relatedProject['card_image_alt'] ?? $relatedProject['name'] }}" loading="lazy">
                                <div class="nm-project-info">
                                    <div><h3 class="nm-project-name">{{ $relatedProject['name'] }}</h3><x-text tag="p" class="nm-project-description">{{ $relatedProject['card_description'] }}</x-text></div>
                                    <div class="nm-project-tags" aria-label="Project status and category"><span>{{ $relatedProject['status'] }}</span><span>{{ $relatedProject['category'] }}</span></div>
                                </div>
                            </a>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
</x-studio::page>
