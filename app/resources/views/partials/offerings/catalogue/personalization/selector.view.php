{{--
    Service fit selector for tailored catalogue recommendations.

    Usage:
        <x-...service-fit-selector :industries="$industries" :business-needs="$business_needs" />

    Extending:
        - Add a step: push an entry to $steps below (types: "choice" or "fields").
        - Change featured options: :featured-industries="['retail', ...]" or :featured-needs-limit="6".
        - Replace the optional fields: :journey="[...]" (see $defaultJourney for the shape).
        - Async mode: :async="true" posts via fetch and expects JSON:
              { "summary": "optional string", "recommendations": [ { "title": "", "url": "", "description": "" } ] }
          Any failure falls back to a normal form submit.
        - Events (bubble from the root): "nm-fit:change" and "nm-fit:result", both with detail.values.

    Without JavaScript every step is visible and the form submits normally.
--}}
@props([
    'industries' => [],
    'business_needs' => [],
    'heading' => 'We champion the bold to achieve the extraordinary.',
    'intro' => 'Start with the description that fits your business, then choose your industry or business need. Optional details refine the mandate recommendations.',
    'action' => '/services/recommendations',
    'recommendationsAction' => null,
    'id' => 'nm-service-fit',
    'featuredIndustries' => ['retail', 'private-equity', 'advanced-manufacturing-services', 'technology', 'oil-gas', 'healthcare-life-sciences', 'chemicals', 'consumer-products', 'mining', 'financial-services'],
    'featuredNeedsLimit' => 10,
    'journey' => null,
    'async' => false,
    'method' => 'post',
    'minCategories' => 1,
    'initialAnswers' => [],
    'showMinError' => false,
    'qualified' => false,
    'image' => 'market-fit/operations-team.jpg',
    'imageAlt' => 'A team collaborating around a table',
    'stepImages' => [],
    'stepImageAlts' => [],
    'services' => [],
    'practiceMap' => [],
    'servicesByPractice' => [],
    'engagementMap' => [],
    'searchQuery' => '',
    'selectedPractice' => '',
    'selectedEngagement' => '',
    'ownerOnly' => false,
])

@php
    $flow = \App\Studio\Presentation\ServiceFitFlow::build(
        $industries,
        $business_needs,
        $journey,
        $featuredIndustries,
        (int) $featuredNeedsLimit,
    );
    $steps = $flow['steps'];
    $journeyFields = $flow['journeyFields'];
    $summaryFields = $flow['summaryFields'];
    $summaryGroups = $flow['summaryGroups'];
@endphp

<style>
.nm-fit { --nm-fit-accent: var(--primary-600, #2563eb); --nm-fit-line: var(--border-default, var(--nm-line)); --nm-fit-muted: var(--text-secondary, var(--nm-muted)); }
.nm-fit [hidden] { display: none !important; }
.nm-fit-section [hidden] { display: none !important; }
.nm-fit-section { margin: clamp(2rem, 5vw, 4rem) 0 3rem; }
.nm-fit-layout { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.12fr); align-items: center; gap: clamp(32px, 4vw, 64px); width: 100%; max-width: 1500px; margin-inline: auto; }
.nm-fit__visuals { min-width: 0; }
.nm-fit__visual { min-width: 0; aspect-ratio: 1 / 1; overflow: hidden; background: #eee; }
.nm-fit__visual .nm-imagen { width: 100%; height: 100%; }
.nm-fit__content { min-width: 0; }
.nm-page .nm-fit__heading { margin: 0 0 .55rem; font: 500 clamp(1.45rem, 2.2vw, 1.9rem)/1.2 var(--nm-body); letter-spacing: -.015em; text-transform: none; }
.nm-fit__intro { margin: 0 0 1.25rem; color: var(--nm-fit-muted); font: 400 .95rem/1.5 var(--nm-body); }

/* Progress and steps. */
.nm-fit__progress { display: none; gap: .5rem; margin: 0 0 1.25rem; padding: 0; list-style: none; }
.nm-fit.is-enhanced .nm-fit__progress { display: flex; }
.nm-fit__crumb { flex: 1; display: flex; align-items: baseline; gap: .5rem; padding-top: .4rem; border-top: 2px solid var(--nm-fit-line); color: var(--nm-fit-muted); font-size: .7rem; }
.nm-fit__crumb.is-done, .nm-fit__crumb.is-active { border-top-color: var(--nm-fit-accent); }
.nm-fit__crumb.is-active { color: inherit; font-weight: 600; }
.nm-fit__crumb-num { font-variant-numeric: tabular-nums; }
.nm-fit__step { margin: 0 0 1.25rem; padding: 0; border: 0; min-width: 0; }
.nm-fit__legend { margin: 0 0 .75rem; padding: 0; font: 500 .9rem/1.4 var(--nm-body, inherit); outline: none; }
.nm-fit__meta { margin-left: .4rem; font-size: .72rem; font-weight: 400; color: var(--nm-fit-muted); }
.nm-fit__grid { display: flex; align-items: flex-start; flex-wrap: wrap; gap: .65rem; }
.nm-fit__grid--more { margin-top: .65rem; }
.nm-fit__option { --nm-option-accent: #64748b; position: relative; display: inline-flex; width: fit-content; max-width: 100%; align-items: center; justify-content: center; gap: .5rem; min-height: 42px; padding: .5rem .85rem; border: 1px solid color-mix(in srgb, var(--nm-option-accent) 38%, white); border-radius: 999px; color: var(--text-primary, var(--nm-ink)); background: color-mix(in srgb, var(--nm-option-accent) 5%, white); font-size: .84rem; font-weight: 500; text-align: center; cursor: pointer; transition: border-color .15s ease, background .15s ease, color .15s ease, box-shadow .15s ease; }
.nm-fit__option input { position: absolute; width: 1px; height: 1px; overflow: hidden; opacity: 0; }
.nm-fit__option:hover { border-color: var(--nm-option-accent); background: color-mix(in srgb, var(--nm-option-accent) 10%, white); }
.nm-fit__option:has(input:checked) { border-color: var(--nm-option-accent); color: var(--nm-option-accent); background: color-mix(in srgb, var(--nm-option-accent) 12%, white); box-shadow: 0 0 0 1px color-mix(in srgb, var(--nm-option-accent) 30%, transparent); }
.nm-fit__option:has(input:focus-visible) { outline: 2px solid var(--nm-option-accent); outline-offset: 3px; }
.nm-fit__option-icon { display: inline-flex; flex: 0 0 auto; color: var(--nm-option-accent); }
.nm-fit__choice-actions { display: flex; align-items: center; gap: .35rem 1rem; flex-wrap: wrap; margin-top: .55rem; }
.nm-fit__fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: .65rem; }
.nm-fit__field { display: grid; gap: .25rem; font-size: .78rem; }
.nm-fit__step + .nm-fit__step { margin-top: 1.75rem; }
.nm-fit__step:first-of-type { margin-top: 0; }
.nm-fit__error { margin: .75rem 0 0; font-size: .875rem; color: rgb(var(--danger-600, 220 38 38)); }

/* Actions and result. */
.nm-fit__actions { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; }
.nm-fit__result { width: 100%; margin-top: 1.5rem; outline: none; }
.nm-fit__summary { width: 100%; margin: 0 0 1.25rem; }
.nm-page .nm-fit__summary-title { margin: 0; font: 500 clamp(1rem, 1.5vw, 1.2rem)/1.8 var(--nm-body); letter-spacing: 0; text-transform: none; }
.nm-fit__summary-profile { margin: .35rem 0 0; font: 400 .92rem/1.9 var(--nm-body); }
.nm-fit__summary-details { margin: .3rem 0 0; color: var(--nm-fit-muted); font: 400 .84rem/1.8 var(--nm-body); }
.nm-fit__summary-select { display: inline-flex !important; width: auto !important; min-width: 0; max-width: min(100%, 21rem); margin: 0 .08em; vertical-align: baseline; }
.nm-fit__summary-select .fi-input-wrp-content-ctn { display: inline-flex; width: auto; min-width: 0; }
.nm-fit__summary-select .fi-select-input { display: inline-block; width: auto !important; min-width: 7rem; max-width: min(100%, 21rem); padding-block: .15rem; font-size: .9em; vertical-align: baseline; }
.nm-color-select { position: relative; display: inline-block; min-width: 0; max-width: 100%; vertical-align: middle; --nm-color-select-accent: #64748b; }
.nm-color-select__native { min-width: 0; max-width: 100%; }
.nm-color-select.is-enhanced .nm-color-select__native { display: none !important; }
.nm-color-select__trigger[hidden], .nm-color-select__menu[hidden] { display: none !important; }
.nm-color-select__trigger:not([hidden]) { display: inline-flex; width: auto; max-width: 100%; min-height: 2rem; align-items: center; gap: .45rem; padding: .2rem .55rem; border: 1px solid color-mix(in srgb, var(--nm-color-select-accent) 42%, white); border-radius: .55rem; color: var(--nm-color-select-accent); background: color-mix(in srgb, var(--nm-color-select-accent) 8%, white); font: inherit; line-height: 1.25; text-align: left; cursor: pointer; vertical-align: middle; }
.nm-color-select__current-label { min-width: 0; overflow-wrap: anywhere; }
.nm-color-select__trigger > svg { flex: 0 0 auto; margin-left: .2rem; }
.nm-color-select__menu:not([hidden]) { position: absolute; z-index: 30; top: calc(100% + .35rem); left: 0; display: grid; width: max-content; min-width: 100%; max-width: min(22rem, calc(100vw - 2rem)); max-height: min(19rem, 55vh); overflow: auto; padding: .3rem; border: 1px solid var(--nm-fit-line); border-radius: .65rem; background: var(--surface-panel, #fff); box-shadow: 0 12px 32px rgb(15 23 42 / .16); }
.nm-color-select__option { display: flex; align-items: center; gap: .6rem; width: 100%; min-height: 2.4rem; padding: .45rem .6rem; border: 0; border-radius: .4rem; color: var(--text-primary, #1f2937); background: transparent; font: 400 .88rem/1.35 var(--nm-body, sans-serif); text-align: left; cursor: pointer; }
.nm-color-select__option:hover, .nm-color-select__option:focus-visible, .nm-color-select__option[aria-selected="true"] { color: var(--nm-option-accent); background: color-mix(in srgb, var(--nm-option-accent) 10%, white); outline: none; }
.nm-color-select__option-icon, .nm-color-select__current-icon { display: inline-flex; flex: 0 0 auto; color: var(--nm-option-accent, var(--nm-color-select-accent)); }
.nm-color-select__option { --nm-option-accent: var(--option-accent, #64748b); }
.nm-fit__result-note { margin: 0 0 1.25rem; color: var(--nm-fit-muted); font-size: .9rem; line-height: 1.5; }
.nm-page .nm-fit__result-title { margin: 1.25rem 0 .65rem; font: 500 1.1rem/1.35 var(--nm-body); letter-spacing: 0; text-transform: none; }
.nm-fit__result > p:last-child { margin: .75rem 0 0; }
.nm-fit__all-view { position: relative; width: 100%; min-width: 0; min-height: 0; box-sizing: border-box; padding: .25rem 2.5rem .5rem 0; container-type: inline-size; }
.nm-fit__all-header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin: 0 0 .5rem; }
.nm-page .nm-fit__all-title { margin: 0; font: 500 1rem/1.3 var(--nm-body); letter-spacing: 0; text-transform: none; }
.nm-fit__all-close { position: absolute; top: 0; right: 0; }
.nm-fit__all-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); column-gap: clamp(14px, 3.5cqw, 48px); }
.nm-fit__all-column { display: grid; align-content: start; }
.nm-fit__all-column { min-width: 0; }
.nm-fit-section .fi-link.nm-fit__all-option { display: flex; width: 100%; min-width: 0; align-items: center; justify-content: flex-start; min-height: 44px; height: auto; padding: .65rem 0; border: 0; border-bottom: 1px solid color-mix(in srgb, var(--nm-option-accent) 24%, #d6d6d6); border-radius: 0; color: var(--nm-option-accent); background: transparent !important; background-image: none !important; box-shadow: none !important; font-size: .86rem; font-weight: 500; text-align: left; white-space: normal; }
.nm-fit-section .nm-fit__all-option .fi-link-label { display: flex; flex-direction: row; align-items: center; justify-content: flex-start; gap: .55rem; width: 100%; color: inherit; text-align: left; }
.nm-fit-section .nm-fit__all-option svg { flex: 0 0 17px; }
.nm-fit-section .fi-link.nm-fit__all-option:hover { color: var(--nm-option-accent); background: color-mix(in srgb, var(--nm-option-accent) 5%, transparent) !important; }

@container (max-width: 760px) {
    .nm-fit__all-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 1rem; }
}
@container (max-width: 480px) {
    .nm-fit__all-view { padding-right: 2rem; }
    .nm-fit__all-grid { grid-template-columns: minmax(0, 1fr); column-gap: 0; }
}

@media (max-width: 760px) {
    .nm-fit-section { margin-top: 1.75rem; margin-bottom: 2rem; }
    .nm-fit-layout { grid-template-columns: 1fr; gap: 1.5rem; }
    .nm-fit__visual { aspect-ratio: 16 / 10; }
    .nm-fit__heading { font-size: clamp(1.4rem, 6vw, 1.8rem); }
    .nm-fit__intro { margin-bottom: 1rem; font-size: .9rem; }
    .nm-page .nm-fit__summary-title { font-size: .98rem; line-height: 2; }
    .nm-fit__summary-select { max-width: 100%; }
    .nm-fit__summary-select .fi-select-input { min-width: 0; max-width: calc(100vw - 3rem); font-size: .84rem; }
    .nm-fit__progress { gap: .35rem; }
    .nm-fit__crumb { font-size: .7rem; }
    .nm-fit__option { min-height: 40px; padding: .5rem .6rem; font-size: .8rem; }
}

@media (prefers-reduced-motion: reduce) {
    .nm-fit__option { transition: none; }
}
</style>

<section class="nm-fit-section" data-nm-fit-component aria-labelledby="{{ $id }}-heading">
    <div class="nm-fit__main" data-nm-fit-main>
        <header class="nm-fit__section-intro">
            <h2 class="nm-fit__heading" id="{{ $id }}-heading">{{ $heading }}</h2>
            <p class="nm-fit__intro">{{ $intro }}</p>
        </header>
    <div class="nm-fit-layout" data-nm-fit-layout>
        <div class="nm-fit__visuals">
            @foreach ($steps as $i => $step)
                @php $stepKey = $step['key']; @endphp
                <div class="nm-fit__visual" data-nm-step-visual data-step-image="{{ $i }}" @if ($i !== 0) hidden @endif>
                    @include('studio::partials.offerings.catalogue.personalization.step-visual', [
                        'image' => $stepImages[$stepKey] ?? ($stepKey === 'need' ? ($stepImages['business-need'] ?? $image) : $image),
                        'alt' => $stepImageAlts[$stepKey] ?? ($stepKey === 'need' ? ($stepImageAlts['business-need'] ?? $imageAlt) : $imageAlt),
                        'storageKey' => $id . '-image-' . $stepKey,
                    ])
                </div>
            @endforeach
        </div>
        <div class="nm-fit__content" data-nm-fit-content>
            <div class="nm-fit" id="{{ $id }}" data-nm-fit data-async="{{ $async ? 'true' : 'false' }}" data-has-initial-answers="{{ $initialAnswers !== [] ? 'true' : 'false' }}" data-server-qualified="{{ $qualified ? 'true' : 'false' }}" data-state-cookie="nm_service_fit_state" data-csrf-token="{{ \Webkernel\Csrf::token('form') }}" data-recommendations-action="{{ $recommendationsAction }}">
        <ol class="nm-fit__progress" aria-label="Progress">
            @foreach ($steps as $i => $step)
                <li class="nm-fit__crumb" data-nm-crumb>
                    <span class="nm-fit__crumb-num">{{ $i + 1 }}</span>
                    <span class="nm-fit__crumb-label">{{ $step['label'] }}</span>
                </li>
            @endforeach
        </ol>
        <form id="{{ $id }}-form" action="{{ $action }}" method="{{ strtolower($method) }}" data-nm-form data-min-categories="{{ $minCategories }}">
            @if (strtolower($method) === 'post')
                @csrf
            @endif

            @foreach ($steps as $i => $step)
                <fieldset class="nm-fit__step" data-nm-step data-category="{{ $step['category'] }}" data-label="{{ $step['label'] }}" data-required="{{ $step['required'] ? 'true' : 'false' }}">
                    <legend class="nm-fit__legend" tabindex="-1">
                        {{ $i + 1 }}. {{ $step['title'] }}
                        <span class="nm-fit__meta">{{ $step['key'] === 'business-structure' ? 'Choose one' : ($step['type'] === 'fields' ? 'Optional · Your journey' : 'Choose one') }}</span>
                    </legend>

                    @if ($step['type'] === 'choice')
                        <div class="nm-fit__grid">
                            @foreach ($step['options'] as $slug => $label)
                                @php $oid = $id . '-' . $step['key'] . '-' . $slug; @endphp
                                @php $optionStyle = $step['optionStyles'][$slug]; $optionIcon = $optionStyle['icon']; $optionColor = $optionStyle['color']; @endphp
                                <label for="{{ $oid }}" class="nm-fit__option" style="--nm-option-accent:{{ $optionColor }}">
                                    <x-webkernel-platform::input.radio :id="$oid" :name="$step['name']" :value="$slug" :required="$step['required']" :checked="($initialAnswers[$step['name']] ?? '') === $slug"></x-webkernel-platform::input.radio>
                                    <span class="nm-fit__option-icon" aria-hidden="true">{!! icon($optionIcon, '', '', 'lucide', 17, 17, ['aria_hidden' => true]) !!}</span>
                                    <span data-nm-text>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @if ($step['more'] !== [])
                            <div hidden aria-hidden="true">
                                @foreach ($step['more'] as $slug => $label)
                                    @php $oid = $id . '-' . $step['key'] . '-' . $slug; @endphp
                                    <x-webkernel-platform::input.radio :id="$oid" :name="$step['name']" :value="$slug" :checked="($initialAnswers[$step['name']] ?? '') === $slug"></x-webkernel-platform::input.radio>
                                @endforeach
                            </div>
                        @endif

                        <div class="nm-fit__choice-actions">
                            @if ($step['more'] !== [])
                                <x-webkernel-platform::link tag="button" type="button" color="primary" size="sm" :data-nm-show-all="$step['key']">{{ $step['more_label'] }}</x-webkernel-platform::link>
                            @endif
                            @if ($i < count($steps) - 1 && $step['key'] !== 'business-structure')
                                <x-webkernel-platform::link tag="button" type="button" color="gray" size="sm" data-nm-skip-question>Skip for now</x-webkernel-platform::link>
                            @endif
                        </div>
                    @elseif ($step['type'] === 'fields')
                        <div class="nm-fit__fields">
                            @foreach ($step['fields'] as $field)
                                @php $fieldId = $id . '-' . $field['name']; @endphp
                                <label class="nm-fit__field">
                                    <span>{{ $field['label'] }}</span>
                                    <x-webkernel-platform::input.wrapper>
                                    @include('studio::styled-select.styled-select', ['id' => $fieldId, 'name' => $field['name'], 'ariaLabel' => $field['label'], 'options' => $field['options'], 'optionStyles' => $field['optionStyles'], 'selected' => $initialAnswers[$field['name']] ?? ''])
                                    </x-webkernel-platform::input.wrapper>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    @if ($step['required'])
                        <p class="nm-fit__error" role="alert" data-nm-error hidden>{{ $step['error'] }}</p>
                    @endif
                </fieldset>
            @endforeach

            <div class="nm-fit__actions">
                <x-webkernel-platform::button type="button" color="gray" outlined data-nm-back hidden>Back</x-webkernel-platform::button>
                <x-webkernel-platform::button type="submit" color="primary" data-nm-submit>Show tailored offers</x-webkernel-platform::button>
                <x-webkernel-platform::button type="button" color="gray" outlined data-nm-reset hidden>Reset</x-webkernel-platform::button>
            </div>
            <p class="nm-fit__error" role="alert" data-nm-min-error @unless ($showMinError) hidden @endunless>Choose a business profile and at least one industry or business need.</p>
        </form>

    </div>
        </div>
    </div>
    <div class="nm-fit__result" role="status" aria-live="polite" tabindex="-1" data-nm-result hidden>
        <div class="nm-fit__summary" data-nm-summary>
            <h2 class="nm-fit__summary-title">Here are the details shaping your recommendations</h2>
            <p class="nm-fit__summary-profile">
                @foreach ($summaryGroups['profile'] as $field)
                    {{ $field['before'] }}
                    @include('studio::styled-select.styled-select', ['id' => $id . '-summary-' . $field['name'], 'ariaLabel' => $field['label'], 'summaryAnswer' => $field['name'], 'className' => 'nm-fit__summary-select', 'options' => $field['options'], 'optionStyles' => $field['optionStyles'], 'selected' => $initialAnswers[$field['name']] ?? '', 'placeholder' => $field['placeholder']]){{ $field['after'] }}
                @endforeach
            </p>
            <p class="nm-fit__summary-details">
                @foreach ($summaryGroups['details'] as $field)
                    {{ $field['before'] }}
                    @include('studio::styled-select.styled-select', ['id' => $id . '-summary-' . $field['name'], 'ariaLabel' => $field['label'], 'summaryAnswer' => $field['name'], 'className' => 'nm-fit__summary-select', 'options' => $field['options'], 'optionStyles' => $field['optionStyles'], 'selected' => $initialAnswers[$field['name']] ?? '', 'placeholder' => $field['placeholder']]){{ $field['after'] }}
                @endforeach
            </p>
            <p class="nm-fit__summary-details">
                @foreach ($summaryGroups['discovery'] as $field)
                    {{ $field['before'] }}
                    @include('studio::styled-select.styled-select', ['id' => $id . '-summary-' . $field['name'], 'ariaLabel' => $field['label'], 'summaryAnswer' => $field['name'], 'className' => 'nm-fit__summary-select', 'options' => $field['options'], 'optionStyles' => $field['optionStyles'], 'selected' => $initialAnswers[$field['name']] ?? '', 'placeholder' => $field['placeholder']]){{ $field['after'] }}
                @endforeach
            </p>
        </div>
        @include('studio::partials.offerings.catalogue.personalization.recommendations', [
            'practiceMap' => $practiceMap,
            'engagementMap' => $engagementMap,
            'searchQuery' => $searchQuery,
            'selectedPractice' => $selectedPractice,
            'selectedEngagement' => $selectedEngagement,
            'ownerOnly' => $ownerOnly,
            'services' => $services,
            'servicesByPractice' => $servicesByPractice,
        ])
    </div>
    </div>
    <div class="nm-fit__all-view" data-nm-fit-all-view hidden aria-live="polite">
        @foreach ($steps as $step)
            @if ($step['type'] === 'choice' && $step['more'] !== [])
                <div data-nm-all-panel="{{ $step['key'] }}" hidden>
                    <header class="nm-fit__all-header">
                        <h3 class="nm-fit__all-title">All {{ strtolower(str_replace('View all ', '', $step['more_label'])) }}</h3>
                    </header>
                    <x-webkernel-platform::link tag="button" type="button" color="gray" size="sm" class="nm-fit__all-close" aria-label="Close all options" data-nm-close-all>
                        <x-webkernel::icon icon="x" set="lucide" width="20" height="20" aria-hidden="true" />
                    </x-webkernel-platform::link>
                    <div class="nm-fit__all-grid">
                        @foreach ($step['all_columns'] as $column)
                            <div class="nm-fit__all-column">
                                @foreach ($column as $slug => $label)
                                    @php $allOptionId = $id . '-' . $step['key'] . '-' . $slug; @endphp
                                    @php $optionStyle = $step['optionStyles'][$slug] ?? $step['moreStyles'][$slug] ?? ['color' => '#64748b', 'icon' => 'circle-help']; $optionIcon = $optionStyle['icon']; $optionStyleCss = '--nm-option-accent:' . $optionStyle['color']; @endphp
                                    <x-webkernel-platform::link tag="button" type="button" class="nm-fit__all-option" :data-nm-select-id="$allOptionId" :style="$optionStyleCss">
                                        {!! icon($optionIcon, '', '', 'lucide', 17, 17, ['aria_hidden' => true]) !!}
                                        {{ $label }}
                                    </x-webkernel-platform::link>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</section>

<script>
(function () {
    function init(root) {
        var form = root.querySelector('[data-nm-form]');
        var steps = Array.prototype.slice.call(root.querySelectorAll('[data-nm-step]'));
        var crumbs = Array.prototype.slice.call(root.querySelectorAll('[data-nm-crumb]'));
        if (!form || !steps.length) return;

        var component = root.closest('[data-nm-fit-component]');
        var mainView = component.querySelector('[data-nm-fit-main]');
        var allView = component.querySelector('[data-nm-fit-all-view]');
        var allPanels = Array.prototype.slice.call(component.querySelectorAll('[data-nm-all-panel]'));
        var btnBack = root.querySelector('[data-nm-back]');
        var btnSubmit = root.querySelector('[data-nm-submit]');
        var btnReset = root.querySelector('[data-nm-reset]');
        var result = component.querySelector('[data-nm-result]');
        var layout = component.querySelector('[data-nm-fit-layout]');
        var stepVisuals = Array.prototype.slice.call(component.querySelectorAll('[data-nm-step-visual]'));
        var resetResult = component.querySelector('[data-nm-reset-result]');
        var minError = root.querySelector('[data-nm-min-error]');
        var minCategories = Number(form.getAttribute('data-min-categories') || 1);
        var summary = component.querySelector('[data-nm-summary]');
        var summaryControls = Array.prototype.slice.call(component.querySelectorAll('[data-nm-summary-answer]'));
        var styledSelects = Array.prototype.slice.call(component.querySelectorAll('[data-nm-color-select]'));
        var list = component.querySelector('[data-nm-recommendations]');
        var recommendationIds = [];
        var isAsync = root.getAttribute('data-async') === 'true';
        var cookieName = root.getAttribute('data-state-cookie');
        var current = 0;
        var completed = root.getAttribute('data-server-qualified') === 'true';
        root.classList.add('is-enhanced');
        form.noValidate = true;

        function syncStyledSelect(select) {
            var wrapper = select.closest('[data-nm-color-select]');
            if (!wrapper) return;
            var trigger = wrapper.querySelector('[data-nm-color-trigger]');
            var label = wrapper.querySelector('[data-nm-current-label]');
            var icon = wrapper.querySelector('[data-nm-current-icon]');
            var option = select.selectedOptions[0];
            if (!trigger || !option) return;
            var style = option.dataset.color ? 'color-mix(in srgb, ' + option.dataset.color + ' 10%, white)' : 'transparent';
            wrapper.style.setProperty('--nm-color-select-accent', option.dataset.color || '#64748b');
            trigger.style.backgroundColor = style;
            trigger.style.borderColor = option.dataset.color || '#cbd5e1';
            trigger.style.color = option.dataset.color || 'inherit';
            if (label) label.textContent = option.textContent.trim();
            var optionButton = wrapper.querySelector('.nm-color-select__option[data-value="' + CSS.escape(option.value) + '"]');
            if (icon) {
                icon.replaceChildren();
                var optionIcon = optionButton?.querySelector('.nm-color-select__option-icon');
                if (optionIcon) icon.append(...Array.from(optionIcon.cloneNode(true).childNodes));
            }
            wrapper.querySelectorAll('.nm-color-select__option').forEach(function (button) {
                button.setAttribute('aria-selected', button.dataset.value === option.value ? 'true' : 'false');
            });
        }

        function closeStyledSelect(wrapper, returnFocus) {
            var menu = wrapper.querySelector('[data-nm-color-menu]');
            var trigger = wrapper.querySelector('[data-nm-color-trigger]');
            if (menu) menu.hidden = true;
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
            if (returnFocus && trigger) trigger.focus();
        }

        function enhanceStyledSelect(wrapper) {
            var select = wrapper.querySelector('select');
            var trigger = wrapper.querySelector('[data-nm-color-trigger]');
            var menu = wrapper.querySelector('[data-nm-color-menu]');
            if (!select || !trigger || !menu || wrapper.dataset.enhanced === 'true') return;
            wrapper.dataset.enhanced = 'true';
            wrapper.classList.add('is-enhanced');
            trigger.hidden = false;
            trigger.setAttribute('aria-controls', (select.id || 'nm-select') + '-options');
            menu.id = (select.id || 'nm-select') + '-options';
            syncStyledSelect(select);

            trigger.addEventListener('click', function () {
                var opening = menu.hidden;
                menu.hidden = !opening;
                trigger.setAttribute('aria-expanded', opening ? 'true' : 'false');
                if (opening) {
                    var selected = menu.querySelector('[aria-selected="true"]') || menu.querySelector('.nm-color-select__option');
                    selected?.focus();
                }
            });

            menu.querySelectorAll('.nm-color-select__option').forEach(function (optionButton) {
                optionButton.addEventListener('click', function () {
                    select.value = optionButton.dataset.value;
                    select.dispatchEvent(new Event('input', { bubbles: true }));
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    syncStyledSelect(select);
                    closeStyledSelect(wrapper, true);
                });
                optionButton.addEventListener('keydown', function (event) {
                    var options = Array.from(menu.querySelectorAll('.nm-color-select__option'));
                    var index = options.indexOf(optionButton);
                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        event.preventDefault();
                        options[(index + (event.key === 'ArrowDown' ? 1 : options.length - 1)) % options.length]?.focus();
                    } else if (event.key === 'Home' || event.key === 'End') {
                        event.preventDefault();
                        options[event.key === 'Home' ? 0 : options.length - 1]?.focus();
                    } else if (event.key === 'Escape') {
                        event.preventDefault();
                        closeStyledSelect(wrapper, true);
                    }
                });
            });

            select.addEventListener('change', function () { syncStyledSelect(select); });
            trigger.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    menu.hidden = false;
                    trigger.setAttribute('aria-expanded', 'true');
                    (menu.querySelector('[aria-selected="true"]') || menu.querySelector('.nm-color-select__option'))?.focus();
                }
            });
        }

        styledSelects.forEach(enhanceStyledSelect);
        document.addEventListener('click', function (event) {
            styledSelects.forEach(function (wrapper) {
                if (!wrapper.contains(event.target)) closeStyledSelect(wrapper, false);
            });
        });

        function values() {
            var out = {};
            new FormData(form).forEach(function (value, key) {
                if (key !== '_token' && value !== '') out[key] = value;
            });
            return out;
        }

        function saveState() {
            var state = encodeURIComponent(JSON.stringify({ question: current, answers: values(), completed: completed, recommendationIds: recommendationIds }));
            document.cookie = cookieName + '=' + state + '; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        }

        function clearState() {
            document.cookie = cookieName + '=; Max-Age=0; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        }

        function readState() {
            var entry = document.cookie.split('; ').find(function (cookie) { return cookie.indexOf(cookieName + '=') === 0; });
            if (!entry) return null;
            try { return JSON.parse(decodeURIComponent(entry.slice(cookieName.length + 1))); }
            catch { return null; }
        }

        function restoreAnswers(answers) {
            if (!answers || typeof answers !== 'object') return;
            form.querySelectorAll('input[type="radio"]').forEach(function (input) {
                input.checked = answers[input.name] === input.value;
            });
            form.querySelectorAll('select[name]').forEach(function (select) {
                if (typeof answers[select.name] === 'string' && Array.prototype.some.call(select.options, function (option) { return option.value === answers[select.name]; })) {
                    select.value = answers[select.name];
                    syncStyledSelect(select);
                }
            });
            summaryControls.forEach(function (select) {
                if (typeof answers[select.dataset.nmSummaryAnswer] === 'string') {
                    select.value = answers[select.dataset.nmSummaryAnswer];
                    syncStyledSelect(select);
                }
            });
        }

        function show(index, focus, persist) {
            current = Math.max(0, Math.min(index, steps.length - 1));
            steps.forEach(function (step, i) { step.hidden = i !== current; });
            stepVisuals.forEach(function (visual, i) { visual.hidden = i !== current; });
            crumbs.forEach(function (crumb, i) {
                crumb.classList.toggle('is-active', i === current);
                crumb.classList.toggle('is-done', i < current);
                if (i === current) crumb.setAttribute('aria-current', 'step');
                else crumb.removeAttribute('aria-current');
            });
            if (btnBack) btnBack.hidden = current === 0;
            if (btnSubmit) btnSubmit.hidden = current !== steps.length - 1;
            if (focus) steps[current].querySelector('legend')?.focus({ preventScroll: false });
            if (persist !== false) saveState();
        }

        function advanceFromChoice(input) {
            var selectedQuestion = steps.indexOf(input.closest('[data-nm-step]'));
            if (selectedQuestion !== current || current >= steps.length - 1) return;
            window.setTimeout(function () {
                if (current === selectedQuestion && input.checked) show(selectedQuestion + 1, true);
            }, 180);
        }

        function hasValue(step) {
            var controls = step.querySelectorAll('input, select, textarea');
            for (var i = 0; i < controls.length; i++) {
                var c = controls[i];
                if (c.type === 'radio' || c.type === 'checkbox') { if (c.checked) return true; }
                else if (c.value) return true;
            }
            return false;
        }

        function answeredCategories() {
            var categories = new Set();
            steps.forEach(function (step) {
                if (hasValue(step)) categories.add(step.getAttribute('data-category'));
            });
            return categories.size;
        }

        function canSkipQuestion(questionIndex) {
            var possibleCategories = new Set();
            steps.forEach(function (step, index) {
                if (index !== questionIndex && hasValue(step)) possibleCategories.add(step.getAttribute('data-category'));
            });
            steps.slice(questionIndex + 1).forEach(function (step) {
                possibleCategories.add(step.getAttribute('data-category'));
            });
            return possibleCategories.size >= minCategories;
        }

        function setError(step, visible) {
            var el = step.querySelector('[data-nm-error]');
            if (el) el.hidden = !visible;
        }

        function syncReset() {
            var any = Object.keys(values()).length > 0 || !result.hidden;
            if (btnReset) btnReset.hidden = !any;
        }

        function closeAllOptions() {
            allView.hidden = true;
            mainView.hidden = false;
        }

        root.addEventListener('nm-fit:complete', function (event) {
            completed = true;
            if (Array.isArray(event.detail?.recommendationIds)) recommendationIds = event.detail.recommendationIds.filter(function (id) { return typeof id === 'string'; });
            root.setAttribute('data-completed', 'true');
            root.setAttribute('data-recommendation-ids', JSON.stringify(recommendationIds));
            saveState();
        });

        component.querySelectorAll('[data-nm-show-all]').forEach(function (button) {
            button.addEventListener('click', function () {
                mainView.hidden = true;
                allView.hidden = false;
                allPanels.forEach(function (panel) { panel.hidden = panel.getAttribute('data-nm-all-panel') !== button.getAttribute('data-nm-show-all'); });
            });
        });

        component.querySelectorAll('[data-nm-close-all]').forEach(function (button) {
            button.addEventListener('click', closeAllOptions);
        });

        component.querySelectorAll('[data-nm-skip-question]').forEach(function (button) {
            button.addEventListener('click', function () {
                var questionIndex = steps.indexOf(button.closest('[data-nm-step]'));
                if (questionIndex !== current || questionIndex >= steps.length - 1) return;
                if (!canSkipQuestion(questionIndex)) {
                    if (minError) minError.hidden = false;
                    return;
                }
                if (minError) minError.hidden = true;
                show(questionIndex + 1, true);
            });
        });

        component.querySelectorAll('[data-nm-select-id]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = document.getElementById(button.getAttribute('data-nm-select-id'));
                if (!input) return;
                input.checked = true;
                input.dispatchEvent(new Event('change', { bubbles: true }));
                closeAllOptions();
            });
        });

        function summaryText() {
            var parts = [];
            steps.forEach(function (step) {
                var checked = step.querySelector('input[type="radio"]:checked');
                if (!checked) return;
                var text = checked.closest('label').querySelector('[data-nm-text]');
                parts.push(step.getAttribute('data-label') + ': ' + (text ? text.textContent.trim() : checked.value));
            });
            return parts.join(' · ');
        }

        function render(payload) {
            payload = payload || {};
            if (!summaryControls.length) summary.textContent = payload.summary || summaryText();
            if (list) list.textContent = '';
            (payload.recommendations || []).forEach(function (item) {
                if (!list) return;
                var li = document.createElement('li');
                var title = item.title || '';
                if (item.url && /^(\/|https?:\/\/)/.test(item.url)) {
                    var a = document.createElement('a');
                    a.href = item.url;
                    a.textContent = title;
                    li.appendChild(a);
                } else {
                    li.appendChild(document.createTextNode(title));
                }
                if (item.description) {
                    var span = document.createElement('span');
                    span.textContent = ' – ' + item.description;
                    li.appendChild(span);
                }
                list.appendChild(li);
            });
            result.hidden = false;
            layout.hidden = true;
            result.focus();
            syncReset();
            root.dispatchEvent(new CustomEvent('nm-fit:result', { bubbles: true, detail: { values: values(), payload: payload } }));
        }

        if (btnReset) btnReset.addEventListener('click', function () {
            form.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach(function (input) { input.checked = false; });
            form.querySelectorAll('select[name]').forEach(function (select) {
                select.selectedIndex = 0;
                syncStyledSelect(select);
            });
            summaryControls.forEach(function (summarySelect) {
                var field = summarySelect.dataset.nmSummaryAnswer;
                var control = Array.prototype.slice.call(form.querySelectorAll('[name]')).find(function (item) {
                    return item.name === field && item.type !== 'radio';
                });
                var radioSelected = form.querySelector('input[type="radio"][name="' + field + '"]:checked');
                summarySelect.value = radioSelected ? radioSelected.value : (control ? control.value : '');
                syncStyledSelect(summarySelect);
            });
            result.hidden = true;
            layout.hidden = false;
            steps.forEach(function (step) { setError(step, false); });
            if (minError) minError.hidden = true;
            closeAllOptions();
            clearState();
            completed = false;
            recommendationIds = [];
            root.setAttribute('data-completed', 'false');
            root.setAttribute('data-recommendation-ids', '[]');
            show(0, true, false);
            syncReset();
            form.dispatchEvent(new Event('reset', { bubbles: true }));
            root.dispatchEvent(new CustomEvent('nm-fit:change', { bubbles: true, detail: { values: {} } }));
        });

        if (resetResult && btnReset) resetResult.addEventListener('click', function () { btnReset.click(); });

        if (btnBack) btnBack.addEventListener('click', function () { show(current - 1, true); });

        form.addEventListener('click', function (e) {
            var radio = e.target.matches('input[type="radio"]')
                ? e.target
                : e.target.closest('label')?.querySelector('input[type="radio"]');
            if (radio) advanceFromChoice(radio);
        });

        form.addEventListener('change', function (e) {
            var step = e.target.closest('[data-nm-step]');
            if (e.target.name) summaryControls.forEach(function (select) {
                if (select.dataset.nmSummaryAnswer === e.target.name) {
                    select.value = e.target.value;
                    syncStyledSelect(select);
                }
            });
            if (step) setError(step, false);
            if (minError && answeredCategories() >= minCategories) minError.hidden = true;
            syncReset();
            root.dispatchEvent(new CustomEvent('nm-fit:change', { bubbles: true, detail: { values: values() } }));
            saveState();
            if (e.target.type === 'radio') advanceFromChoice(e.target);
        });

        summaryControls.forEach(function (select) {
            select.addEventListener('change', function () {
                var refreshOffers = completed || !result.hidden;
                var field = select.dataset.nmSummaryAnswer;
                var controls = Array.prototype.slice.call(form.querySelectorAll('[name]'));
                var control = controls.find(function (item) {
                    return item.name === field && (item.type !== 'radio' || item.value === select.value);
                });
                if (!control) return;
                completed = false;
                recommendationIds = [];
                root.setAttribute('data-completed', 'false');
                root.setAttribute('data-recommendation-ids', '[]');
                if (control.type === 'radio') control.checked = true;
                else control.value = select.value;
                control.dispatchEvent(new Event('change', { bubbles: true }));
                if (refreshOffers) form.requestSubmit();
            });
        });

        form.addEventListener('submit', function (e) {
            var firstRequired = steps.findIndex(function (step) { return step.getAttribute('data-required') === 'true' && !hasValue(step); });
            if (firstRequired >= 0) {
                e.preventDefault();
                setError(steps[firstRequired], true);
                show(firstRequired, true);
                return;
            }
            if (answeredCategories() < minCategories) {
                e.preventDefault();
                if (minError) minError.hidden = false;
                var firstUnanswered = steps.findIndex(function (step) { return !hasValue(step); });
                show(firstUnanswered < 0 ? 0 : firstUnanswered, true);
                return;
            }
            if (minError) minError.hidden = true;
            if (!isAsync) return; // Native submit.

            e.preventDefault();
            if (btnSubmit) btnSubmit.disabled = true;
            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (r) { if (!r.ok) throw new Error(String(r.status)); return r.json(); })
                .then(render)
                .catch(function () { form.submit(); }) // Fall back to a normal submit.
                .then(function () { if (btnSubmit) btnSubmit.disabled = false; });
        });

        var state = readState();
        var hasServerAnswers = root.getAttribute('data-has-initial-answers') === 'true';
        if (!hasServerAnswers && state) {
            restoreAnswers(state.answers);
            completed = completed || state.completed === true;
            recommendationIds = Array.isArray(state.recommendationIds) ? state.recommendationIds.filter(function (id) { return typeof id === 'string'; }) : [];
        }
        root.setAttribute('data-completed', completed ? 'true' : 'false');
        root.setAttribute('data-recommendation-ids', JSON.stringify(recommendationIds));
        var firstUnanswered = steps.findIndex(function (step) { return !hasValue(step); });
        var question = hasServerAnswers
            ? (firstUnanswered < 0 ? steps.length - 1 : firstUnanswered)
            : (state && Number.isInteger(state.question) ? state.question : 0);
        show(question, false, false);
        saveState();
        syncReset();
    }

    document.querySelectorAll('[data-nm-fit]').forEach(init);
})();
</script>
