@php
use App\Studio\Presentation\ServicesPageData;
@endphp
@php
    $pageData = ServicesPageData::build($_GET, $_COOKIE);
    $mandateCount = $pageData['mandateCount'];
    $services = $pageData['services'];
    $servicesByPractice = $pageData['servicesByPractice'];
    $industryOptions = $pageData['industryOptions'];
    $businessNeedOptions = $pageData['businessNeedOptions'];
    $searchQuery = $pageData['searchQuery'];
    $ownerOnly = $pageData['ownerOnly'];
    $practiceMap = $pageData['practiceMap'];
    $engagementMap = $pageData['engagementMap'];
    $selectedPractice = $pageData['selectedPractice'];
    $selectedEngagement = $pageData['selectedEngagement'];
    $initialAnswers = $pageData['initialAnswers'];
    $fitQualified = $pageData['fitQualified'];
    $fitAttempted = $pageData['fitAttempted'];
@endphp

<x-studio::page
    title="Services — Numerimondes"
    description="Digital assets, systems and teams, built to compound. Fixed-scope, partner-led mandates from Numerimondes.">
    <style>
        .nm-marketplace-layout { max-width:1600px; margin:0 auto; }
        .nm-marketplace-main { min-width:0; }
        .nm-marketplace-results { margin:0 0 15px; color:#77746e; font:400 10px/1.4 var(--nm-title); letter-spacing:.1em; text-transform:uppercase; }
        .nm-marketplace-practice-group { margin:0 0 34px; }
        .nm-marketplace-practice-heading { margin:0 0 14px; padding:0 0 9px; display:flex; align-items:baseline; justify-content:space-between; gap:16px; border-bottom:1px solid var(--border-default, var(--nm-line)); }
        .nm-marketplace-practice-heading h2 { margin:0; font:400 11px/1.4 var(--nm-title); letter-spacing:.13em; text-transform:uppercase; }
        .nm-marketplace-practice-heading span { color:#77746e; font:400 9px/1.4 var(--nm-title); letter-spacing:.08em; }
        .nm-marketplace-empty { padding:70px 30px; border-top:1px solid rgba(17,17,17,.2); text-align:center; }
        .nm-marketplace-empty h2 { margin:0 0 12px; font:400 13px/1.4 var(--nm-title); letter-spacing:.13em; text-transform:uppercase; }
        .nm-marketplace-empty p { margin:0 0 20px; font:400 16px/1.45 var(--nm-body); }
        .nm-marketplace-empty a { width:fit-content; display:inline-flex; align-items:center; gap:5px; color:var(--primary-600); font:400 9px/1.4 var(--nm-title); letter-spacing:.14em; text-transform:uppercase; text-underline-offset:5px; }
        .nm-services-marketplace [hidden] { display:none !important; }
        @media (max-width:700px) { .nm-marketplace-results { font-size:8px; } .nm-marketplace-empty { padding:50px 15px; } .nm-marketplace-empty h2 { font-size:11px; } .nm-marketplace-empty p { font-size:14px; } }
    </style>

    <main class="nm-page nm-services-marketplace">
      @include('studio::pages.services.inc.introduction.inc', ['mandate_count' => $mandateCount])

      @include('studio::pages.services.inc.personalization-selector.inc', [
            'industries' => $industryOptions,
            'business_needs' => $businessNeedOptions,
            'action' => simple_site('studio', 'services'),
            'recommendationsAction' => simple_site('studio', 'services/recommendations'),
            'stepImages' => [
                'business-structure' => 'services/img/business-structure-workspace.jpg',
                'industry' => 'services/img/operations-team.jpg',
                'need' => 'services/img/business-need-planning.jpg',
                'journey' => 'services/img/business-journey-workshop.jpg',
            ],
            'stepImageAlts' => [
                'business-structure' => 'A shared business workspace with people working at laptops',
                'industry' => 'A team working together around a table',
                'need' => 'A business planning its next steps on a strategy board',
                'journey' => 'A team discussing ideas in a workshop',
            ],
            'method' => 'get',
            'minCategories' => 2,
            'initialAnswers' => $initialAnswers,
            'showMinError' => $fitAttempted && ! $fitQualified,
            'qualified' => $fitQualified,
            'services' => $services,
            'practiceMap' => $practiceMap,
            'servicesByPractice' => $servicesByPractice,
            'engagementMap' => $engagementMap,
            'searchQuery' => $searchQuery,
            'selectedPractice' => $selectedPractice,
            'selectedEngagement' => $selectedEngagement,
            'ownerOnly' => $ownerOnly,
        ])
    </main>
    <script>
        (() => {
            const form = document.getElementById('services-filters');
            if (!form) return;

            const query = form.querySelector('[name="q"]');
            const practice = form.querySelector('[name="practice"]');
            const engagement = form.querySelector('[name="engagement"]');
            const owner = form.querySelector('[name="owner"]');
            const fitForm = document.getElementById('nm-service-fit-form');
            const fitRoot = fitForm?.closest('[data-nm-fit]');
            const fitComponent = fitRoot?.closest('[data-nm-fit-component]');
            const recommendationsAction = fitRoot?.dataset.recommendationsAction;
            const fitLayout = fitComponent?.querySelector('[data-nm-fit-layout]');
            const fitResult = fitComponent?.querySelector('[data-nm-result]');
            const fitResultNote = fitComponent?.querySelector('[data-nm-result-note]');
            const fitMinimumError = fitRoot?.querySelector('[data-nm-min-error]');
            const catalogue = document.getElementById('nm-services-catalogue');
            const cards = [...document.querySelectorAll('.nm-services-marketplace .nm-marketplace-card')];
            const groups = [...document.querySelectorAll('.nm-services-marketplace .nm-marketplace-practice-group')];
            const result = document.getElementById('services-results');
            const empty = document.getElementById('services-empty');

            const recordEvent = (event) => {
                const eventData = fitForm ? new FormData(fitForm) : new FormData();
                eventData.set('event', event);
                if (!recommendationsAction) return;
                fetch(recommendationsAction, { method:'POST', credentials:'same-origin', keepalive:true, headers:{Accept:'application/json','X-CSRF-Token':fitRoot?.dataset.csrfToken || ''}, body:eventData }).catch(() => {});
            };
            document.addEventListener('click', (event) => {
                if (event.target instanceof Element && event.target.closest('[name="currency"]')) recordEvent('currency_change');
            }, {capture:true});


            const update = () => {
                const term = query.value.trim().toLocaleLowerCase();
                let visibleCount = 0;

                cards.forEach((card) => {
                    const group = card.closest('.nm-marketplace-practice-group');
                    const matches = card.dataset.fitMatch !== 'false'
                        && (!practice.value || group?.dataset.practice === practice.value)
                        && (!engagement.value || card.dataset.engagement === engagement.value)
                        && (!owner.checked || (Number(card.dataset.price) > 0 && Number(card.dataset.price) < 50000))
                        && (!term || card.dataset.search.includes(term));
                    card.hidden = !matches;
                    if (matches) visibleCount++;
                });

                groups.forEach((group) => {
                    const visible = [...group.querySelectorAll('.nm-marketplace-card')].filter((card) => !card.hidden).length;
                    group.hidden = visible === 0;
                    const count = group.querySelector('[data-practice-count]');
                    if (count) count.textContent = `${visible} ${visible === 1 ? 'offer' : 'offers'}`;
                });

                result.textContent = `${visibleCount} ${visibleCount === 1 ? 'offer' : 'offers'}`;
                empty.hidden = visibleCount !== 0;
            };

            form.addEventListener('input', update);
            form.addEventListener('change', update);
            form.addEventListener('reset', () => window.setTimeout(update, 0));
            form.addEventListener('submit', (event) => event.preventDefault());
            fitForm?.addEventListener('submit', async (event) => {
                event.preventDefault();
                const industry = fitForm.querySelector('[name="industry"]:checked');
                const businessNeed = fitForm.querySelector('[name="business_need"]:checked');
                const journey = Object.fromEntries([...new FormData(fitForm).entries()]
                    .filter(([name, value]) => !['_token', '_csrf_id', 'industry', 'business_need'].includes(name) && value !== ''));
                const answeredCategories = Number(Boolean(industry)) + Number(Boolean(businessNeed)) + Number(Object.keys(journey).length > 0);
                if (answeredCategories < 2) {
                    if (fitMinimumError) fitMinimumError.hidden = false;
                    return;
                }
                if (fitMinimumError) fitMinimumError.hidden = true;
                fitResultNote.textContent = Object.keys(journey).length
                    ? 'These mandates match your industry and business priorities. Your company profile helped refine the selection.'
                    : 'These mandates match your industry and business need. Add your company size, revenue or ownership to refine the selection.';
                let mandateIds = [];
                let recommendationsLoaded = false;
                try {
                    const recommendationData = new FormData(fitForm);
                    recommendationData.set('_token', fitRoot.dataset.csrfToken || '');
                    recommendationData.set('_csrf_id', 'form');
                    const response = await fetch(recommendationsAction, {
                        method: 'POST',
                        body: recommendationData,
                        headers: { Accept: 'application/json', 'X-CSRF-Token': fitRoot.dataset.csrfToken },
                        credentials: 'same-origin',
                    });
                    if (!response.ok) throw new Error('Recommendation request failed.');
                    const payload = await response.json();
                    mandateIds = (payload.recommendations || [])
                        .filter((recommendation) => recommendation.type === 'mandate')
                        .map((recommendation) => recommendation.id);
                    const selectedMandates = new Set(mandateIds);
                    cards.forEach((card) => { card.dataset.fitMatch = selectedMandates.has(card.dataset.offeringId) ? 'true' : 'false'; });
                    recommendationsLoaded = true;
                } catch {
                    cards.forEach((card) => { card.dataset.fitMatch = 'false'; });
                    fitResultNote.textContent = 'The mandate matches could not be loaded. Please try again.';
                }
                fitResult.hidden = false;
                fitLayout.hidden = true;
                fitForm.querySelector('[data-nm-reset]').hidden = false;
                catalogue.hidden = false;
                if (recommendationsLoaded) fitRoot?.dispatchEvent(new CustomEvent('nm-fit:complete', { bubbles: true, detail: { recommendationIds: mandateIds } }));
                update();

                fitResult.scrollIntoView({
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                    block: 'start',
                });
            });
            fitForm?.addEventListener('reset', () => window.setTimeout(() => {
                fitResult.hidden = true;
                fitLayout.hidden = false;
                cards.forEach((card) => { delete card.dataset.fitMatch; });
                fitForm.querySelector('[data-nm-reset]').hidden = true;
                catalogue.hidden = true;
                if (fitMinimumError) fitMinimumError.hidden = true;
                update();
            }, 0));

            if (fitRoot?.dataset.completed === 'true') {
                let restoredMandateIds = [];
                try { restoredMandateIds = JSON.parse(fitRoot.dataset.recommendationIds || '[]'); } catch {}
                const selectedMandates = new Set(restoredMandateIds);
                cards.forEach((card) => { card.dataset.fitMatch = selectedMandates.has(card.dataset.offeringId) ? 'true' : 'false'; });
                if (selectedMandates.size > 0) {
                    const hasJourney = [...new FormData(fitForm).entries()].some(([name, value]) => !['_token', '_csrf_id', 'industry', 'business_need'].includes(name) && value !== '');
                    fitResultNote.textContent = hasJourney
                        ? 'These mandates match your industry and business priorities. Your company profile helped refine the selection.'
                        : 'These mandates match your industry and business need. Add your company size, revenue or ownership to refine the selection.';
                    fitResult.hidden = false;
                    fitLayout.hidden = true;
                    catalogue.hidden = false;
                    fitForm.querySelector('[data-nm-reset]').hidden = false;
                }
            }
            update();
        })();
    </script>
</x-studio::page>
