@php
use App\Studio\Catalog\ProjectCatalog;
use App\Studio\Presentation\ImagenPreloads;
@endphp
@props([
    'project' => [],
])

@php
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

.nm-project-detail-cover figcaption {
  padding: 10px 50px 0;
  color: var(--nm-muted);
  font: 400 10px/1.4 var(--nm-body);
}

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
}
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
                    <p class="nm-project-detail-wordmark">{{ $project['name'] }}</p>
                @endif
                <p class="nm-project-detail-meta">
                    {{ $project['category'] }} <span aria-hidden="true">·</span> {{ $project['status'] }}
                </p>
            </div>

            <div class="nm-project-detail-summary">
                <h1>{{ $project['headline'] }}</h1>
                <p>{{ $project['introduction'] }}</p>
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
            <figcaption>{{ $project['visual_note'] }}</figcaption>
        </figure>

        <div class="nm-project-detail-sections">
            @foreach ($project['sections'] as $section)
                <section class="nm-project-detail-section">
                    <h2>{{ $section['title'] }}</h2>

                    <div class="nm-project-detail-copy">
                        @foreach ($section['paragraphs'] ?? [] as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach

                        @if (! empty($section['items']))
                            <ul>
                                @foreach ($section['items'] as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        @endif

                        @if (! empty($section['note']))
                            <p class="nm-project-detail-note">{{ $section['note'] }}</p>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>

        <section class="nm-project-detail-cta">
            <h2>Explore this with Numerimondes</h2>
            <form class="nm-service-inquiry-launch" action="{{ simple_site('studio', 'service-inquiry/select') }}" method="post">
                @csrf
                @if (is_string($project['call_to_action']['service_slug'] ?? null))
                    <input type="hidden" name="services[]" value="{{ $project['call_to_action']['service_slug'] }}">
                @endif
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

                @include('studio::pages.projects.inc.showcase-list.inc', [
                    'cards' => $relatedProjects,
                    'card_type' => 'project',
                    'variant' => 'grid',
                    'modifier' => 'nm-projects--related',
                    'label' => 'Other projects',
                    'heading_level' => 3,
                ])
            </section>
        @endif
    </main>
</x-studio::page>
