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
    'intro' => 'Answer any two of these questions and put our thinking to work on your challenges.',
    'action' => '/services/recommendations',
    'id' => 'nm-service-fit',
    'featuredIndustries' => ['retail', 'private-equity', 'advanced-manufacturing-services', 'technology', 'oil-gas', 'healthcare-life-sciences', 'chemicals', 'consumer-products', 'mining', 'financial-services'],
    'featuredNeedsLimit' => 10,
    'journey' => null,
    'async' => false,
    'autoAdvance' => false,
    'method' => 'post',
    'minCategories' => 1,
    'initialAnswers' => [],
    'showMinError' => false,
    'image' => 'market-fit/operations-team.jpg',
    'imageAlt' => 'A team collaborating around a table',
])

@php
    $defaultJourney = [
        ['name' => 'team_size', 'label' => 'Full-time team size', 'options' => ['' => 'Any', 'solo' => 'Solo', '2-10' => '2–10', '11-50' => '11–50', '51+' => '51+']],
        ['name' => 'annual_revenue', 'label' => 'Annual revenue', 'options' => ['' => 'Prefer not to say', 'under-1m' => 'Under 1M MAD', '1m-10m' => '1–10M MAD', '10m-50m' => '10–50M MAD', '50m+' => '50M+ MAD']],
        ['name' => 'profit_margin', 'label' => 'Net profit margin', 'options' => ['' => 'Prefer not to say', 'negative' => 'Below 0%', '0-10' => '0–10%', '11-25' => '11–25%', '26+' => '26%+']],
        ['name' => 'ownership', 'label' => 'Ownership', 'options' => ['' => 'Any', 'solo' => 'Solo owner', 'partners' => 'With partners']],
        ['name' => 'discovery', 'label' => 'When did you discover Numerimondes?', 'options' => ['' => 'Prefer not to say', 'recent' => 'Recently', 'months' => 'A few months ago', 'year+' => 'Over a year ago']],
    ];
    $journeyFields = $journey ?? $defaultJourney;

    // Split options into [featured, rest]. $featured is a list of slugs or a max count.
    $split = static function (array $all, array|int $featured): array {
        if (is_int($featured)) {
            return [array_slice($all, 0, $featured, true), array_slice($all, $featured, null, true)];
        }
        $main = [];
        foreach ($featured as $slug) {
            if (isset($all[$slug])) {
                $main[$slug] = $all[$slug];
            }
        }
        return [$main, array_diff_key($all, $main)];
    };

    [$industryMain, $industryRest] = $split($industries, $featuredIndustries);
    [$needMain, $needRest] = $split($business_needs, (int) $featuredNeedsLimit);

    /*
     * Single source of truth for the flow. Each step renders, validates and
     * shows up in the progress bar from this array only.
     */
    $steps = [
        [
            'key' => 'industry', 'type' => 'choice', 'name' => 'industry',
            'label' => 'Industry', 'title' => 'What is your industry?',
            'required' => false, 'error' => '',
            'options' => $industryMain, 'more' => $industryRest, 'more_label' => 'View all industries',
        ],
        [
            'key' => 'need', 'type' => 'choice', 'name' => 'business_need',
            'label' => 'Business need', 'title' => 'What is your business need?',
            'required' => false, 'error' => '',
            'options' => $needMain, 'more' => $needRest, 'more_label' => 'View all business needs',
        ],
        [
            'key' => 'journey', 'type' => 'fields',
            'label' => 'Your journey', 'title' => 'Where are you in your business journey?',
            'required' => false, 'error' => '',
            'fields' => $journeyFields,
        ],
    ];

    // Drop choice steps that have no options at all, then reindex.
    $steps = array_values(array_filter(
        $steps,
        static fn (array $s): bool => $s['type'] !== 'choice' || $s['options'] !== [] || $s['more'] !== []
    ));
@endphp

<style>
.nm-fit { --nm-fit-accent: rgb(var(--primary-600, 37 99 235)); --nm-fit-line: var(--border-default, #cbd5e1); --nm-fit-muted: var(--text-secondary, #64748b); }
.nm-fit [hidden] { display: none !important; }
.nm-fit-section { margin: 0 0 3rem; }
.nm-fit-layout { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.12fr); align-items: center; gap: clamp(32px, 4vw, 64px); width: 100%; max-width: 1500px; margin-inline: auto; }
.nm-fit__visual { min-width: 0; aspect-ratio: 1 / 1; overflow: hidden; background: #eee; }
.nm-fit__visual .nm-imagen { width: 100%; height: 100%; }
.nm-fit__content { min-width: 0; }
.nm-page .nm-fit__heading { max-width: 650px; margin: 0 0 1.15rem; font: 500 clamp(2rem, 3.1vw, 2.9rem)/1.1 var(--nm-body); letter-spacing: -.025em; text-transform: none; }
.nm-fit__intro { max-width: 660px; margin: 0 0 1.6rem; color: var(--nm-fit-muted); font: 400 1.2rem/1.6 var(--nm-body); }

/* Progress and steps. */
.nm-fit__progress { display: none; gap: .5rem; margin: 0 0 1.25rem; padding: 0; list-style: none; }
.nm-fit.is-enhanced .nm-fit__progress { display: flex; }
.nm-fit__crumb { flex: 1; display: flex; align-items: baseline; gap: .5rem; padding-top: .5rem; border-top: 3px solid var(--nm-fit-line); color: var(--nm-fit-muted); font-size: .8rem; }
.nm-fit__crumb.is-done, .nm-fit__crumb.is-active { border-top-color: var(--nm-fit-accent); }
.nm-fit__crumb.is-active { color: inherit; font-weight: 600; }
.nm-fit__crumb-num { font-variant-numeric: tabular-nums; }
.nm-fit__step { margin: 0 0 1.25rem; padding: 0; border: 0; min-width: 0; }
.nm-fit__legend { margin: 0 0 1rem; padding: 0; font: 500 1rem/1.4 var(--nm-body, inherit); outline: none; }
.nm-fit__meta { margin-left: .5rem; font-size: .875rem; font-weight: 400; color: var(--nm-fit-muted); }
.nm-fit__grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr)); gap: .65rem; }
.nm-fit__grid--more { margin-top: .65rem; }
.nm-fit__option { position: relative; display: flex; width: 100%; align-items: center; justify-content: center; min-height: 50px; padding: .65rem 1rem; border: 1px solid #ededed; border-radius: 999px; color: #c41218; background: var(--surface-panel, #fff); font-size: 1rem; font-weight: 500; text-align: center; cursor: pointer; transition: border-color .15s ease, background .15s ease, color .15s ease, box-shadow .15s ease; }
.nm-fit__option input { position: absolute; width: 1px; height: 1px; overflow: hidden; opacity: 0; }
.nm-fit__option:hover { border-color: #c41218; }
.nm-fit__option:has(input:checked) { border-color: #c41218; color: #fff; background: #c41218; box-shadow: 0 0 0 1px #c41218; }
.nm-fit__option:has(input:focus-visible) { outline: 2px solid #c41218; outline-offset: 3px; }
.nm-fit__more-toggle { margin-top: .6rem; }
.nm-fit__grid--more { margin-top: .55rem; }
.nm-fit__fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: .75rem; }
.nm-fit__field { display: grid; gap: .25rem; font-size: .875rem; }
.nm-fit__step + .nm-fit__step { margin-top: 1.75rem; }
.nm-fit__step:first-of-type { margin-top: 0; }
.nm-fit__error { margin: .75rem 0 0; font-size: .875rem; color: rgb(var(--danger-600, 220 38 38)); }

/* Actions and result. */
.nm-fit__actions { display: flex; align-items: center; gap: .75rem; flex-wrap: wrap; }
.nm-fit__result { margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--nm-fit-line); outline: none; }
.nm-fit__result p { margin: 0 0 .75rem; }
.nm-fit__result h3 { margin: 0 0 .75rem; }
.nm-fit__result ul { margin: 0; padding-left: 1.25rem; }
.nm-fit__result > p:last-child { margin: .75rem 0 0; }

@media (max-width: 760px) {
    .nm-fit-section { margin-bottom: 2rem; }
    .nm-fit-layout { grid-template-columns: 1fr; gap: 1.5rem; }
    .nm-fit__visual { aspect-ratio: 16 / 10; }
    .nm-fit__heading { font-size: clamp(1.8rem, 8vw, 2.4rem); }
    .nm-fit__intro { margin-bottom: 1.25rem; font-size: 1rem; }
    .nm-fit__progress { gap: .35rem; }
    .nm-fit__crumb { font-size: .7rem; }
    .nm-fit__option { min-height: 44px; padding: .55rem .75rem; font-size: .9rem; }
}

@media (prefers-reduced-motion: reduce) {
    .nm-fit__option { transition: none; }
}
</style>

<section class="nm-fit-section" aria-labelledby="{{ $id }}-heading">
    <div class="nm-fit-layout">
        <div class="nm-fit__visual">
            <x-studio::imagen :images="[$image]" :alt="$imageAlt" />
        </div>
        <div class="nm-fit__content">
            <div class="nm-fit" id="{{ $id }}" data-nm-fit data-async="{{ $async ? 'true' : 'false' }}" data-auto-advance="{{ $autoAdvance ? 'true' : 'false' }}">
        <h2 class="nm-fit__heading" id="{{ $id }}-heading">{{ $heading }}</h2>
        <p class="nm-fit__intro">{{ $intro }}</p>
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
                <fieldset class="nm-fit__step" data-nm-step data-label="{{ $step['label'] }}" data-required="{{ $step['required'] ? 'true' : 'false' }}">
                    <legend class="nm-fit__legend" tabindex="-1">
                        {{ $i + 1 }}. {{ $step['title'] }}
                        <span class="nm-fit__meta">{{ $step['type'] === 'fields' ? 'Optional · counts as one area' : 'Choose one' }}</span>
                    </legend>

                    @if ($step['type'] === 'choice')
                        <div class="nm-fit__grid">
                            @foreach ($step['options'] as $slug => $label)
                                @php $oid = $id . '-' . $step['key'] . '-' . $slug; @endphp
                                <label for="{{ $oid }}" class="nm-fit__option">
                                    <x-webkernel-platform::input.radio :id="$oid" :name="$step['name']" :value="$slug" :required="$step['required']" :checked="($initialAnswers[$step['name']] ?? '') === $slug"></x-webkernel-platform::input.radio>
                                    <span data-nm-text>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>

                        @if ($step['more'] !== [])
                            @php $moreId = $id . '-' . $step['key'] . '-more'; @endphp
                            @php $moreOpenLabel = 'Show fewer '.strtolower(str_replace('View all ', '', $step['more_label'])); @endphp
                            <x-webkernel-platform::link tag="button" type="button" color="primary" size="sm" class="nm-fit__more-toggle" data-nm-more-toggle aria-expanded="true" :aria-controls="$moreId" :data-open-label="$moreOpenLabel" :data-closed-label="$step['more_label']">{{ $moreOpenLabel }}</x-webkernel-platform::link>
                            <div id="{{ $moreId }}" class="nm-fit__grid nm-fit__grid--more" data-nm-more-panel>
                                @foreach ($step['more'] as $slug => $label)
                                    @php $oid = $id . '-' . $step['key'] . '-' . $slug; @endphp
                                    <label for="{{ $oid }}" class="nm-fit__option">
                                        <x-webkernel-platform::input.radio :id="$oid" :name="$step['name']" :value="$slug" :required="$step['required']" :checked="($initialAnswers[$step['name']] ?? '') === $slug"></x-webkernel-platform::input.radio>
                                        <span data-nm-text>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    @elseif ($step['type'] === 'fields')
                        <div class="nm-fit__fields">
                            @foreach ($step['fields'] as $field)
                                <label class="nm-fit__field">
                                    <span>{{ $field['label'] }}</span>
                                    <select name="{{ $field['name'] }}">
                                        @foreach ($field['options'] as $value => $text)
                                            <option value="{{ $value }}" @selected(($initialAnswers[$field['name']] ?? '') === $value)>{{ $text }}</option>
                                        @endforeach
                                    </select>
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
                <x-webkernel-platform::button type="button" color="primary" data-nm-next hidden>Next</x-webkernel-platform::button>
                <x-webkernel-platform::button type="submit" color="primary" data-nm-submit>Show tailored offers</x-webkernel-platform::button>
                <x-webkernel-platform::button type="button" color="gray" outlined data-nm-reset hidden>Reset</x-webkernel-platform::button>
            </div>
            <p class="nm-fit__error" role="alert" data-nm-min-error @unless ($showMinError) hidden @endunless>Answer at least {{ $minCategories }} areas to see tailored service offers.</p>
        </form>

        <div class="nm-fit__result" role="status" aria-live="polite" tabindex="-1" data-nm-result hidden>
            <p data-nm-summary></p>
            <h3>Recommended for you</h3>
            <ul data-nm-recommendations></ul>
            <p>Your answers unlock the full catalogue below, with a tailored starting point for your brief.</p>
        </div>
    </div>
        </div>
    </div>
</section>

<script>
(function () {
    function init(root) {
        var form = root.querySelector('[data-nm-form]');
        var steps = Array.prototype.slice.call(root.querySelectorAll('[data-nm-step]'));
        var crumbs = Array.prototype.slice.call(root.querySelectorAll('[data-nm-crumb]'));
        if (!form || !steps.length) return;

        var btnBack = root.querySelector('[data-nm-back]');
        var btnNext = root.querySelector('[data-nm-next]');
        var btnSubmit = root.querySelector('[data-nm-submit]');
        var btnReset = root.querySelector('[data-nm-reset]');
        var result = root.querySelector('[data-nm-result]');
        var minError = root.querySelector('[data-nm-min-error]');
        var minCategories = Number(form.getAttribute('data-min-categories') || 1);
        var summary = root.querySelector('[data-nm-summary]');
        var list = root.querySelector('[data-nm-recommendations]');
        var isAsync = root.getAttribute('data-async') === 'true';
        var current = 0;
        root.classList.add('is-enhanced');
        form.noValidate = true;

        function show(index, focus) {
            current = Math.max(0, Math.min(index, steps.length - 1));
            steps.forEach(function (step, i) { step.hidden = i !== current; });
            crumbs.forEach(function (crumb, i) {
                crumb.classList.toggle('is-active', i === current);
                crumb.classList.toggle('is-done', i < current);
                if (i === current) crumb.setAttribute('aria-current', 'step');
                else crumb.removeAttribute('aria-current');
            });
            if (btnBack) btnBack.hidden = current === 0;
            if (btnNext) btnNext.hidden = current === steps.length - 1;
            if (btnSubmit) btnSubmit.hidden = current !== steps.length - 1;
            if (focus) steps[current].querySelector('legend')?.focus({ preventScroll: false });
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

        function setError(step, visible) {
            var el = step.querySelector('[data-nm-error]');
            if (el) el.hidden = !visible;
        }

        function values() {
            var out = {};
            new FormData(form).forEach(function (v, k) { if (k !== '_token' && v !== '') out[k] = v; });
            return out;
        }

        function syncReset() {
            var any = Object.keys(values()).length > 0 || !result.hidden;
            if (btnReset) btnReset.hidden = !any;
        }

        root.querySelectorAll('[data-nm-more-toggle]').forEach(function (toggle) {
            var panel = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!panel) return;
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            toggle.textContent = toggle.getAttribute('data-closed-label');
            toggle.addEventListener('click', function () {
                panel.hidden = !panel.hidden;
                toggle.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
                toggle.textContent = panel.hidden ? toggle.getAttribute('data-closed-label') : toggle.getAttribute('data-open-label');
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
            summary.textContent = payload.summary || summaryText();
            list.textContent = '';
            (payload.recommendations || []).forEach(function (item) {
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
            result.focus();
            syncReset();
            root.dispatchEvent(new CustomEvent('nm-fit:result', { bubbles: true, detail: { values: values(), payload: payload } }));
        }

        if (btnReset) btnReset.addEventListener('click', function () {
            form.reset();
            result.hidden = true;
            steps.forEach(function (step) { setError(step, false); });
            if (minError) minError.hidden = true;
            show(0, true);
            syncReset();
            root.dispatchEvent(new CustomEvent('nm-fit:change', { bubbles: true, detail: { values: {} } }));
        });

        if (btnNext) btnNext.addEventListener('click', function () { show(current + 1, true); });
        if (btnBack) btnBack.addEventListener('click', function () { show(current - 1, true); });

        form.addEventListener('change', function (e) {
            var step = e.target.closest('[data-nm-step]');
            if (step) setError(step, false);
            if (minError && steps.filter(hasValue).length >= minCategories) minError.hidden = true;
            syncReset();
            root.dispatchEvent(new CustomEvent('nm-fit:change', { bubbles: true, detail: { values: values() } }));
        });

        form.addEventListener('submit', function (e) {
            var answeredCategories = steps.filter(hasValue).length;
            if (answeredCategories < minCategories) {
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

        show(0, false);
        syncReset();
    }

    document.querySelectorAll('[data-nm-fit]').forEach(init);
})();
</script>
