(() => {
            const welcome = document.getElementById('nm-welcome-dialog');
            let region = '';
            try { region = new Intl.Locale(navigator.language || 'en').region; } catch {}
            const regionalCurrency = { MA:'MAD', US:'USD', GB:'GBP', CA:'CAD', AU:'AUD', CH:'CHF', JP:'JPY' }[region];
            if (welcome && regionalCurrency) welcome.dataset.suggestedCurrency = regionalCurrency;
            let welcomeSeen = true;
            try { welcomeSeen = localStorage.getItem('nm_visited') === '1'; } catch {}
            if (welcome && !welcomeSeen) {
                welcome.showModal();
                const finishWelcome = () => {
                    try { localStorage.setItem('nm_visited', '1'); } catch {}
                    welcome.close();
                };
                welcome.querySelectorAll('[data-intent], [data-nm-welcome-dismiss]').forEach((button) => button.addEventListener('click', finishWelcome));
                welcome.addEventListener('cancel', () => { try { localStorage.setItem('nm_visited', '1'); } catch {} }, { once:true });
            }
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
