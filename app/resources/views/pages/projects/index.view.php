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
        }
        .nm-project::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(0deg, rgba(0, 0, 0, 0.48), transparent 58%);
            pointer-events: none;
        }
        .nm-project-link {
            position: relative;
            width: 100%;
            height: 100%;
            padding: 35px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            overflow: hidden;
            color: #fffcf3;
            text-decoration: none;
        }
        .nm-project-image {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
            background: #ded9d1;
            transition: transform 0.5s ease;
        }
        .nm-project-link:hover .nm-project-image {
            transform: scale(1.015);
        }
        .nm-project-info {
            position: relative;
            z-index: 1;
            width: min(100%, 550px);
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 30px;
        }
        .nm-project-info > div:first-child {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        .nm-project-name {
            margin: 0;
            font: 400 16px/1.19 var(--nm-title);
            letter-spacing: 0.19em;
            text-transform: uppercase;
        }
        .nm-project-description {
            max-width: 550px;
            margin: 0;
            font: 400 18px/1.22 var(--nm-body);
            letter-spacing: 0.02em;
        }
        .nm-project-tags {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            gap: 10px;
        }
        .nm-project-tags span {
            min-height: 28px;
            padding: 8px 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            color: #fffcf3;
            background: rgba(145, 142, 133, 0.5);
            font: 400 10px/1.2 var(--nm-body);
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }
        @media (max-width: 1100px) {
            .nm-projects--grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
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
                padding: 25px 20px;
            }
            .nm-project-info {
                gap: 25px;
            }
            .nm-project-name {
                font-size: 12px;
            }
            .nm-project-description {
                font-size: 15px;
            }
            .nm-project-tags {
                gap: 7px;
            }
            .nm-project-tags span {
                min-height: 25px;
                padding: 7px 9px;
                font-size: 8px;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .nm-project-image {
                transition: none;
            }
        }
    </style>
    <main class="nm-page nm-projects-page">
        <section class="nm-about-section" style="margin-top: 5rem">
            <div><h2>Ideas in development</h2></div>
            <div>
                <p>
                    Explore initiatives at different stages of development. Each page identifies its current status and
                    distinguishes concepts from available services.
                </p>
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
                    <div class="nm-project-info">
                        <div>
                            <h2 class="nm-project-name">{{ $project['name'] }}</h2>
                            <p class="nm-project-description">{{ $project['card_description'] }}</p>
                        </div>
                        <div class="nm-project-tags" aria-label="Project status and category">
                            <span>{{ $project['status'] }}</span><span>{{ $project['category'] }}</span>
                        </div>
                    </div>
                </a>
            </article>
            @endforeach
        </section>
    </main>
</x-studio::page>
