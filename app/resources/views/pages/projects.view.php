@php
	use Numerimondes\Offerings\Content\ProjectCatalog;
	$projects = ProjectCatalog::initiatives();
@endphp

<x-studio::page
    title="Projects — Numerimondes"
    description="Explore projects and initiatives developed by Numerimondes."
>
    <style>
        .nm-projects--grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
        }
        .nm-project {
            height: 55vh;
            min-height: 380px;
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
        .nm-project-image {
            transform: scale(1);
            transition: transform 1.1s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
        }
        .nm-project-tags {
            gap: 8px;
        }
        .nm-project-info {
            transition: transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .nm-project-link:hover .nm-project-image,
        .nm-project-link:focus-visible .nm-project-image {
            transform: scale(1.035);
        }
        .nm-project-link:hover .nm-project-info,
        .nm-project-link:focus-visible .nm-project-info {
            transform: translateY(-4px);
        }
        .nm-project-link {
            padding: 32px;
        }
        .nm-project-info .fi-section-header-heading,
        .nm-project-info .fi-section-header-description {
            display: -webkit-box;
            overflow: hidden;
            -webkit-box-orient: vertical;
        }
        .nm-project-info .fi-section-header-heading {
            -webkit-line-clamp: 1;
        }
        .nm-project-info .fi-section-header-description {
            -webkit-line-clamp: 2;
        }
        .nm-project-link:is(:hover, :focus-visible) .nm-project-info .fi-section-header-heading,
        .nm-project-link:is(:hover, :focus-visible) .nm-project-info .fi-section-header-description {
            display: block;
            overflow: visible;
            -webkit-line-clamp: unset;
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
            .nm-project-tags {
                gap: 7px;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            .nm-project::after,
            .nm-project-image,
            .nm-project-info {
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
        <x-hero class="nm-projects-hero">
            <x-slot name="eyebrow"><x-text tag="eyebrow">Numerimondes · Projects</x-text></x-slot>
            <x-slot name="header"><x-text tag="h1">Ideas in development</x-text></x-slot>
            <x-slot name="description"><x-text tag="lead">Explore initiatives at different stages of development. Each page identifies its current status and distinguishes concepts from available services.</x-text></x-slot>
            <x-slot name="actions">
                <x-webkernel-platform::button tag="a" :href="simple_site('studio', 'services')" color="primary">Explore services <x-webkernel::icon icon="arrow-right" set="lucide" width="14" height="14" aria-hidden="true" /></x-webkernel-platform::button>
                <x-webkernel-platform::button tag="a" :href="simple_site('studio', 'contact')" color="gray" outlined>Discuss a project <x-webkernel::icon icon="arrow-right" set="lucide" width="14" height="14" aria-hidden="true" /></x-webkernel-platform::button>
            </x-slot>
        </x-hero>
        <section class="nm-projects--listing bleed-page-1" aria-label="Numerimondes projects">
            <div class="nm-projects nm-projects--grid">
                @foreach ($projects as $project)
                <article
                    class="nm-project project--{{ $project['slug'] }}"
                    style="position: relative; min-width: 0; overflow: hidden; background: #ded9d1"
                >
                    <a
                        class="nm-project-link"
                        href="{{ simple_site('studio', (($project['kind'] ?? 'initiative') === 'service' ? 'services/' : 'projects/').$project['slug']) }}"
                        style="position: relative; z-index: 1; display: flex; width: 100%; height: 100%; flex-direction: column; align-items: flex-start; justify-content: space-between; color: #fffcf3; text-decoration: none"
                    >
                        <img
                            class="nm-project-image"
                            src="{{ simple_site('studio', $project['card_image']) }}"
                            alt="{{ $project['card_image_alt'] ?? $project['name'] }}"
                            loading="lazy"
                            style="position: absolute; z-index: 0; inset: 0; display: block; width: 100%; height: 100%; object-fit: cover; background: #ded9d1"
                        />
                        <div
                            class="nm-project-tags"
                            aria-label="Project status and category"
                            style="position: relative; z-index: 2; display: flex; flex-wrap: wrap; align-items: center"
                        >
                            <x-webkernel-platform::badge color="gray" size="sm">{{ $project['status'] }}</x-webkernel-platform::badge>
                            <x-webkernel-platform::badge color="gray" size="sm">{{ $project['category'] }}</x-webkernel-platform::badge>
                        </div>
                        <div
                            class="nm-project-info"
                            style="position: relative; z-index: 2; width: 100%; max-width: 550px"
                        >
                            <x-webkernel-platform::section
                                :heading="$project['name']"
                                :description="$project['card_description']"
                            />
                        </div>
                    </a>
                </article>
                @endforeach
            </div>
        </section>
    </main>
</x-studio::page>
