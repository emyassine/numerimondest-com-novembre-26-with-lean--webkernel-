(() => {
            const welcome = document.getElementById('nm-welcome-dialog');
            document.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) return;
                const opener = event.target.closest('[data-open-offering]');
                if (opener) {
                    const dialog = document.getElementById(opener.dataset.openOffering || '');
                    if (dialog instanceof HTMLDialogElement) dialog.showModal();
                    return;
                }
                const closer = event.target.closest('[data-close-offering]');
                if (closer) closer.closest('dialog')?.close();
                if (event.target instanceof HTMLDialogElement && event.target.classList.contains('nm-offering-dialog')) {
                    const bounds = event.target.getBoundingClientRect();
                    if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) event.target.close();
                }
            });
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
            let cards = [...document.querySelectorAll('.nm-services-marketplace .nm-marketplace-card')];
            let groups = [...document.querySelectorAll('.nm-services-marketplace .nm-marketplace-practice-group')];
            const result = document.getElementById('services-results');
            const empty = document.getElementById('services-empty');
            const groupRoot = document.querySelector('[data-nm-marketplace-groups]');
            let offeringData = [];
            try { offeringData = JSON.parse(document.getElementById('nm-services-offerings')?.textContent || '[]'); } catch {}
            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' })[character]);
            const shortlistForm = (service) => {
                const name = escapeHtml(service.name || 'service');
                const id = escapeHtml(service.id || '');
                const actionUrl = escapeHtml(groupRoot?.dataset.shortlistAction || '');
                const token = escapeHtml(fitRoot?.dataset.csrfToken || '');
                return `<form class="nm-shortlist-button nm-shortlist-button--compact" action="${actionUrl}" method="post"><input type="hidden" name="_token" value="${token}"><input type="hidden" name="_csrf_id" value="form"><input type="hidden" name="service" value="${id}"><input type="hidden" name="action" value="add"><input type="hidden" name="return_to" value="${escapeHtml(window.location.pathname + window.location.search)}"><button type="submit" aria-label="Add to shortlist: ${name}" aria-pressed="false">Add</button></form>`;
            };
            const createCard = (service, index) => {
                const id = escapeHtml(service.id);
                const href = escapeHtml(service.href);
                const name = escapeHtml(service.name);
                const description = escapeHtml(service.summary || service.description || '');
                const category = escapeHtml(service.category);
                const format = escapeHtml(service.format);
                const status = escapeHtml(service.status);
                const image = escapeHtml(service.image || '');
                const imageAlt = escapeHtml(service.image_alt || service.name);
                const dialogId = `offering-details-${id}`;
                const extensions = Array.isArray(service.extensions) ? service.extensions : [];
                const extensionMarkup = extensions.map((extension) => `<article class="nm-offering-extension"><strong>${escapeHtml(extension.name)}</strong>${extension.description ? `<p>${escapeHtml(extension.description)}</p>` : ''}${extension.price_display ? `<p>+ ${escapeHtml(extension.price_display)}</p>` : ''}${shortlistForm(extension)}</article>`).join('');
                const dialog = `<dialog class="nm-offering-dialog" id="${dialogId}" aria-labelledby="${dialogId}-title"><div class="nm-offering-dialog__body nm-marketplace-card-modal-content"><button class="nm-offering-dialog__close" type="button" data-close-offering aria-label="Close details">×</button><h2 id="${dialogId}-title">${name}</h2><p>${description}</p><p class="nm-marketplace-card-modal-format">${format}</p>${service.price_display ? `<p class="nm-marketplace-card-modal-price">${escapeHtml(service.price_display)}</p>` : ''}${shortlistForm(service)}${extensions.length ? `<h3>Configurable · ${extensions.length} ${extensions.length === 1 ? 'extension' : 'extensions'} available</h3>${extensionMarkup}` : ''}<a class="nm-offering-dialog__link" href="${href}">View full offer</a></div></dialog>`;
                const card = document.createElement('section');
                card.className = `nm-marketplace-card marketplace-service--${id} nm-marketplace-card-item-${index + 1}`;
                card.dataset.offeringId = service.id;
                card.dataset.engagement = String(service.engagement || 'Project').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                card.dataset.priced = service.price_display ? 'true' : 'false';
                card.dataset.price = String(service.price_mad || '');
                card.dataset.search = [service.name, service.category, service.summary, service.description, service.format, service.price_display].filter(Boolean).join(' ').toLocaleLowerCase();
                card.dataset.industries = (service.industries || []).join(',');
                card.dataset.businessNeeds = (service.business_needs || []).join(',');
                card.innerHTML = `<a class="nm-marketplace-card-link" href="${href}"><div class="nm-marketplace-card-image-wrap"><img class="nm-marketplace-card-image" src="${image}" alt="${imageAlt}" width="${Number(service.image_width) || 1200}" height="${Number(service.image_height) || 800}" loading="lazy"><span class="nm-marketplace-card-badge">${category}</span></div><div class="nm-marketplace-card-content"><h3 class="nm-marketplace-card-heading">${name}</h3><p class="nm-marketplace-card-scope">${description}</p>${extensions.length ? `<span class="nm-marketplace-card-badge">Configurable · ${extensions.length} ${extensions.length === 1 ? 'extension' : 'extensions'} available</span>` : ''}${service.price_display ? `<p class="nm-marketplace-card-price">${escapeHtml(service.price_display)}</p>` : ''}</div></a><div class="nm-marketplace-card-footer"><p class="nm-marketplace-card-status">${status} · ${format}</p><div class="nm-marketplace-card-actions"><a class="nm-marketplace-card-action" href="${href}">View offer</a><button class="nm-marketplace-card-action nm-marketplace-card-action--primary" type="button" data-open-offering="${dialogId}">Details</button></div></div>${dialog}`;
                return card;
            };
            const populateCards = (ids) => {
                if (!groupRoot) return;
                const selected = new Set(ids);
                const offerings = offeringData.filter((offering) => selected.has(offering.id));
                const grouped = new Map();
                offerings.forEach((offering) => {
                    const key = offering.practice || 'other';
                    if (!grouped.has(key)) grouped.set(key, []);
                    grouped.get(key).push(offering);
                });
                groupRoot.replaceChildren();
                let index = 0;
                grouped.forEach((items, practice) => {
                    const group = document.createElement('section');
                    group.className = 'nm-marketplace-practice-group';
                    const practiceName = items[0].practice_name || practice;
                    const practiceSlug = String(practiceName).toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
                    group.dataset.practice = practiceSlug;
                    const heading = document.createElement('header');
                    heading.className = 'nm-marketplace-practice-heading';
                    const title = document.createElement('h2');
                    title.id = `nm-marketplace-practice-${practiceSlug}`;
                    title.textContent = practiceName;
                    const count = document.createElement('span');
                    count.dataset.practiceCount = '';
                    count.textContent = `${items.length} ${items.length === 1 ? 'offer' : 'offers'}`;
                    heading.append(title, count);
                    const grid = document.createElement('section');
                    grid.className = 'nm-marketplace-grid';
                    grid.setAttribute('aria-label', `Services in ${title.textContent}`);
                    items.forEach((offering) => grid.append(createCard(offering, index++)));
                    group.append(heading, grid);
                    groupRoot.append(group);
                });
                cards = [...groupRoot.querySelectorAll('.nm-marketplace-card')];
                groups = [...groupRoot.querySelectorAll('.nm-marketplace-practice-group')];
            };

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
                    populateCards(mandateIds);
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
                populateCards(restoredMandateIds);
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
