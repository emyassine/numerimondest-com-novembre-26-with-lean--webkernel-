@php
	use Numerimondes\Offerings\Content\ProjectCatalog;
	$projects = ProjectCatalog::initiatives();
@endphp

<x-studio::page
    title="Projects — Numerimondes"
    description="Explore projects and initiatives developed by Numerimondes."
    :page-width="null"
>
    <style>
        .nm-projects-page > .nm-about-section {
            padding-inline: 0;
        }
        .nm-projects--grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }
        .nm-project {
            position: relative;
            min-width: 0;
            height: 55vh;
            min-height: 380px;
            overflow: hidden;
            background: #ded9d1;
        }
        .nm-project::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(
                180deg,
                rgba(16, 15, 13, 0.22) 0%,
                rgba(16, 15, 13, 0.08) 42%,
                rgba(16, 15, 13, 0.66) 100%
            );
            pointer-events: none;
            transition: opacity 0.85s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .nm-project-link {
            position: relative;
            z-index: 1;
            width: 100%;
            height: 100%;
            padding: 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: flex-start;
            color: #fffcf3;
            text-decoration: none;
        }
        .nm-project-image {
            position: absolute;
            inset: 0;
            z-index: 0;
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
            background: #ded9d1;
            transform: scale(1);
            transition: transform 1.1s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }
        .nm-project-link:hover .nm-project-image,
        .nm-project-link:focus-visible .nm-project-image {
            transform: scale(1.035);
        }
        .nm-project-tags {
            position: relative;
            z-index: 2;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .nm-project-tags span {
            min-height: 28px;
            padding: 6px 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            border: 1px solid rgba(255, 252, 243, 0.24);
            color: #fffcf3;
            background: rgba(255, 252, 243, 0.14);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            font: 400 10px/1 var(--nm-body);
            letter-spacing: 0.14em;
            text-transform: uppercase;
            transition: background-color 0.5s ease, border-color 0.5s ease;
        }
        .nm-project-link:hover .nm-project-tags span,
        .nm-project-link:focus-visible .nm-project-tags span {
            background: rgba(255, 252, 243, 0.2);
            border-color: rgba(255, 252, 243, 0.38);
        }
        .nm-project-info {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 550px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            transition: transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .nm-project-link:hover .nm-project-info,
        .nm-project-link:focus-visible .nm-project-info {
            transform: translateY(-4px);
        }
        .nm-project-info > div:first-child {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        .nm-project-name {
            margin: 0;
            font: 400 15px/1.25 var(--nm-title);
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: #fffcf3;
        }
        .nm-project-description {
            max-width: 44ch;
            margin: 0;
            font: 400 16px/1.45 var(--nm-body);
            letter-spacing: 0.015em;
            color: rgba(255, 252, 243, 0.9);
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        @media (max-width: 1100px) {
            .nm-projects--grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .nm-project-link {
                padding: 28px;
            }
        }
        @media (max-width: 700px) {
            .nm-projects--grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 8px;
            }
            .nm-project {
                height: 72vh;
                height: 72svh;
                min-height: 360px;
            }
            .nm-project-link {
                padding: 22px;
            }
            .nm-project-info > div:first-child {
                gap: 8px;
            }
            .nm-project-name {
                font-size: 13px;
                letter-spacing: 0.18em;
            }
            .nm-project-description {
                font-size: 15px;
                line-height: 1.42;
                -webkit-line-clamp: 4;
            }
            .nm-project-tags {
                gap: 7px;
            }
            .nm-project-tags span {
                min-height: 26px;
                padding: 6px 10px;
                font-size: 9px;
                letter-spacing: 0.12em;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .nm-project::after,
            .nm-project-image,
            .nm-project-info,
            .nm-project-tags span {
                transition: none;
            }
            .nm-project-link:hover .nm-project-image,
            .nm-project-link:focus-visible .nm-project-image {
                transform: none;
            }
            .nm-project-link:hover .nm-project-info,
            .nm-project-link:focus-visible .nm-project-info {
                transform: none;
            }
        }
    </style>
    <main class="nm-page nm-projects-page">
        <section class="nm-about-section" style="margin-top: 5rem">
            <div><h2>Ideas in development</h2></div>
            <div>
            Explore initiatives at different stages of development. Each page identifies its current status and distinguishes concepts from available services.
            </div>
        </section>
        <section class="nm-projects nm-projects--grid nm-projects--listing" aria-label="Numerimondes projects">
            @foreach ($projects as $project)
            <article class="nm-project project--{{ $project['slug'] }}">
                <a
                    class="nm-project-link"
                    href="{{ simple_site('studio', (($project['kind'] ?? 'initiative') === 'service' ? 'services/' : 'projects/').$project['slug']) }}"
                >
                    <img
                        class="nm-project-image"
                        src="{{ simple_site('studio', $project['card_image']) }}"
                        alt="{{ $project['card_image_alt'] ?? $project['name'] }}"
                        loading="lazy"
                    />
                    <div class="nm-project-tags" aria-label="Project status and category">
                        <span>{{ $project['status'] }}</span><span>{{ $project['category'] }}</span>
                    </div>
                    <div class="nm-project-info">
                        <div>
                            <h2 class="nm-project-name">{{ $project['name'] }}</h2>
                            <p class="nm-project-description">{{ $project['card_description'] }}</p>
                        </div>
                    </div>
                </a>
            </article>
            @endforeach
        </section>
    </main>
</x-studio::page>
