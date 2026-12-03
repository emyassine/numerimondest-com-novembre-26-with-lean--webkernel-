@php
    use App\Studio\Integration\Crm\Crm;
    use Webkernel\Session\Session;

    $studioConfig = config('nm-studio', []);
    $contactConfig = $studioConfig['contact'] ?? [];
    $contactError = Session::get('numerimondes.service_inquiry.error');
    $contactErrorMessage = match ($contactError) {
        'invalid' => 'Please check the required fields and try again.',
        'delivery' => 'Your message could not be sent. Please try again or use another contact method.',
        default => '',
    };
    $successKey = $contactConfig['success_session_key'] ?? null;
    $contactSuccess = $contactErrorMessage === '' && is_string($successKey) && $successKey !== ''
        && (bool) Session::get($successKey);
    $contactId = 'nm-contact-' . bin2hex(random_bytes(6));
    $phone = preg_replace('/\D+/', '', (string) ($contactConfig['phone']['display'] ?? ''));
    $whatsapp = preg_replace('/\D+/', '', (string) ($contactConfig['whatsapp']['number'] ?? $phone));
    $internationalNumber = static fn ($value) => preg_match('/^[1-9][0-9]{6,14}$/D', $value) === 1;
    $channelDefinitions = [
        'whatsapp' => ['label' => 'WhatsApp', 'description' => 'Start a direct conversation.', 'action' => 'Open WhatsApp'],
        'linkedin' => ['label' => 'LinkedIn', 'description' => 'Connect with us professionally.', 'action' => 'Open LinkedIn'],
        'email' => ['label' => 'Email', 'description' => 'Write using your email application.', 'action' => 'Write an email'],
        'phone' => ['label' => 'Phone', 'description' => 'Find a number to call.', 'action' => 'Call now'],
        'telegram' => ['label' => 'Telegram', 'description' => 'Start a conversation on Telegram.', 'action' => 'Open Telegram'],
        'teams' => ['label' => 'Microsoft Teams', 'description' => 'Connect through Microsoft Teams.', 'action' => 'Open Teams'],
    ];
    foreach (($contactConfig['channels'] ?? []) as $key => $definition) {
        if (is_string($key) && preg_match('/^[a-z][a-z0-9_-]*$/D', $key) && is_array($definition)) {
            $channelDefinitions[$key] = array_replace($channelDefinitions[$key] ?? [
                'label' => ucfirst($key), 'description' => '', 'action' => 'Open contact',
            ], array_intersect_key($definition, array_flip(['label', 'description', 'action'])));
        }
    }
    $companyChannels = [];
    if ($internationalNumber($whatsapp)) $companyChannels['whatsapp'] = 'https://wa.me/' . $whatsapp;
    if ($internationalNumber($phone)) $companyChannels['phone'] = 'tel:+' . $phone;
    $configuredRecipients = $contactConfig['recipients'] ?? [];
    $company = $configuredRecipients['company'] ?? [];
    $configuredRecipients['company'] = array_replace([
        'label' => 'Numerimondes', 'description' => 'General enquiries and business opportunities.',
        'kind' => 'company', 'country' => null,
    ], $company, ['channels' => array_replace($companyChannels, $company['channels'] ?? [])]);
    $safeContactUrl = static function ($value, $channel): bool {
        if (!is_string($value) || $value === '' || preg_match('/[\x00-\x20\x7f]/', $value)) return false;
        if ($channel === 'email') return preg_match('/^mailto:[^?]+$/iD', $value) === 1
            && filter_var(substr($value, 7), FILTER_VALIDATE_EMAIL) !== false;
        if ($channel === 'phone') return preg_match('/^tel:\+?[0-9]{7,15}$/D', $value) === 1;
        if (filter_var($value, FILTER_VALIDATE_URL) === false
            || strtolower((string) parse_url($value, PHP_URL_SCHEME)) !== 'https') return false;
        if ($channel === 'whatsapp') return in_array(strtolower((string) parse_url($value, PHP_URL_HOST)),
            ['wa.me', 'api.whatsapp.com', 'web.whatsapp.com'], true);
        return true;
    };
    $recipients = [];
    foreach ($configuredRecipients as $key => $recipient) {
        if (!is_array($recipient) || !is_string($key)) continue;
        $links = [];
        foreach (($recipient['channels'] ?? []) as $channel => $url) {
            if (isset($channelDefinitions[$channel]) && $safeContactUrl($url, $channel)) $links[$channel] = $url;
        }
        if ($links === []) continue;
        $country = $recipient['country'] ?? null;
        $recipients[$key] = [
            'id' => $key,
            'label' => (string) ($recipient['label'] ?? $key),
            'description' => (string) ($recipient['description'] ?? ''),
            'kind' => (string) ($recipient['kind'] ?? 'person'),
            'country' => is_array($country) && !empty($country['code']) && !empty($country['label'])
                ? ['code' => strtoupper((string) $country['code']), 'label' => (string) $country['label']] : null,
            'channels' => $links,
        ];
    }
    $recipients = array_values($recipients);
    usort($recipients, static fn ($a, $b) => ($a['id'] === 'company' ? 0 : 1) <=> ($b['id'] === 'company' ? 0 : 1));
    $activeChannels = array_filter($channelDefinitions, static fn ($definition, $key) =>
        count(array_filter($recipients, static fn ($recipient) => isset($recipient['channels'][$key]))) > 0, ARRAY_FILTER_USE_BOTH);
    $contactData = json_encode([
        'channels' => $activeChannels, 'recipients' => $recipients,
        'initial' => $contactErrorMessage !== '' ? 'message' : ($contactSuccess ? 'success' : 'root'),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
@endphp

<x-studio::page title="Contact — Numerimondes" description="Contact Numerimondes about a project, a partnership or a technical discussion.">
<main class="nm-page nm-contact-page">
    <x-webkernel-platform::section :compact="true" class="nm-contact" data-nm-contact aria-label="Contact Numerimondes">
        <script type="application/json" data-contact-config>{!! $contactData !!}</script>

        <header class="nm-contact__header" data-contact-header hidden>
            <button type="button" class="nm-contact__back" data-contact-back aria-label="Go back" hidden>
                {!! icon('arrow-left', set: 'lucide', width: 19, height: 19, attributes: ['aria-hidden' => true]) !!}
            </button>
            <div class="nm-contact__heading">
                <x-text tag="h1-contact" class="nm-contact__title" tabindex="-1" data-contact-title>Get in touch</x-text>
                <x-text tag="p" class="nm-contact__description" data-contact-description>Choose how you would like to reach us.</x-text>
            </div>
        </header>

        <div class="nm-contact__body">
            <div data-contact-view="root" hidden>
                <div class="nm-contact__list" data-contact-root-list></div>
            </div>

            <div data-contact-view="directory" hidden>
                <div class="nm-contact__search" data-contact-search-wrap hidden>
                    {!! icon('search', set: 'lucide', width: 19, height: 19, attributes: ['aria-hidden' => true]) !!}
                    <input type="search" data-contact-search placeholder="Search people or countries" aria-label="Search contacts">
                </div>
                <div class="nm-contact__list" data-contact-directory-list></div>
                <x-text tag="p" class="nm-contact__empty" data-contact-empty hidden>No matching contacts. Try another search.</x-text>
            </div>

            <div data-contact-view="recipient" hidden>
                <div class="nm-contact__identity">
                    <span class="nm-contact__avatar" data-contact-recipient-icon aria-hidden="true"></span>
                    <div class="nm-contact__identity-copy">
                        <x-text tag="p" class="nm-contact__identity-name" data-contact-recipient-name></x-text>
                        <x-text tag="p" class="nm-contact__identity-description" data-contact-recipient-description></x-text>
                        <x-text tag="p" class="nm-contact__identity-country" data-contact-recipient-country hidden></x-text>
                    </div>
                </div>
                <div class="nm-contact__list" data-contact-recipient-list></div>
                <div class="nm-contact__compose" data-contact-whatsapp-compose hidden>
                    <label for="{{ $contactId }}-draft">Message <span>Optional</span></label>
                    <x-webkernel-platform::input.wrapper>
                        <textarea id="{{ $contactId }}-draft" data-contact-draft rows="3" maxlength="1000" class="fi-input block w-full" placeholder="Hello, I would like to get in touch."></textarea>
                    </x-webkernel-platform::input.wrapper>
                    <a class="nm-contact__primary nm-contact__primary--whatsapp" data-contact-whatsapp-link target="_blank" rel="noopener noreferrer">Continue on WhatsApp <span data-contact-external-icon></span></a>
                    <x-text tag="p" class="nm-contact__hint">Opens WhatsApp. You can review your message before sending it.</x-text>
                    <x-text tag="p" class="nm-contact__local-storage-note">This draft is saved only in this browser, not on our servers. Continuing shares it with WhatsApp. <a href="{{ simple_site('studio', 'legal/privacy') }}">How browser storage works</a></x-text>
                </div>
            </div>

            <div data-contact-view="account" hidden>
                <div class="nm-contact__list" data-contact-account-list>
                    <x-studio::card-item :href="Crm::clientLoginUrl()" target="_blank" rel="noopener noreferrer" icon="log-in" trailing-icon="arrow-up-right" title="Sign in to your account" description="Access your projects, requests and support tickets."></x-studio::card-item>
                    <x-studio::card-item :href="Crm::clientRegistrationUrl()" target="_blank" rel="noopener noreferrer" icon="user-round-plus" trailing-icon="arrow-up-right" title="Create a client account" description="Register to manage your requests."></x-studio::card-item>
                    <x-studio::card-item :href="Crm::staffLoginUrl()" target="_blank" rel="noopener noreferrer" icon="briefcase-business" trailing-icon="arrow-up-right" title="Staff and administrator login" description="Sign in to the CRM team workspace."></x-studio::card-item>
                    <x-studio::card-item tag="button" icon="life-buoy" title="Get account assistance" description="Ask for help with access or an existing account." data-contact-open="account-help"></x-studio::card-item>
                </div>
            </div>

            <div data-contact-view="message" @if ($contactSuccess) hidden @endif>
                @if ($contactErrorMessage !== '')
                    <x-text tag="p" class="nm-contact__alert" role="alert">{{ $contactErrorMessage }}</x-text>
                @endif
                <noscript><x-text tag="h1-hero">Contact Numerimondes</x-text><x-text tag="p">Send a message to our team.</x-text></noscript>
                <x-text tag="p" class="nm-contact__local-storage-note">With JavaScript enabled, unsent form details and WhatsApp drafts are saved only in this browser, not on Numerimondes servers. Form details reach us only when you submit; continuing on WhatsApp shares the prepared message with WhatsApp. A successful form submission clears saved drafts. <a href="{{ simple_site('studio', 'legal/privacy') }}">How browser storage works</a></x-text>
                <form action="{{ simple_site('studio', 'service-inquiry') }}" method="post" class="nm-contact__form" data-contact-form>
                    @csrf
                    <input type="hidden" name="return_to" value="contact">
                    <label class="nm-contact__trap" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    <div class="nm-contact__fields">
                        <label for="{{ $contactId }}-name" class="nm-contact__field">Name
                            <x-webkernel-platform::input.wrapper><x-webkernel-platform::input id="{{ $contactId }}-name" name="name" autocomplete="name" maxlength="120" required></x-webkernel-platform::input></x-webkernel-platform::input.wrapper>
                        </label>
                        <label for="{{ $contactId }}-email" class="nm-contact__field">Email
                            <x-webkernel-platform::input.wrapper><x-webkernel-platform::input id="{{ $contactId }}-email" name="email" type="email" autocomplete="email" maxlength="254" required></x-webkernel-platform::input></x-webkernel-platform::input.wrapper>
                        </label>
                        <label for="{{ $contactId }}-company" class="nm-contact__field"><span>Company <small>Optional</small></span>
                            <x-webkernel-platform::input.wrapper><x-webkernel-platform::input id="{{ $contactId }}-company" name="company" autocomplete="organization" maxlength="160"></x-webkernel-platform::input></x-webkernel-platform::input.wrapper>
                        </label>
                        <label for="{{ $contactId }}-phone" class="nm-contact__field"><span>Phone <small>Optional</small></span>
                            <x-webkernel-platform::input.wrapper><x-webkernel-platform::input id="{{ $contactId }}-phone" name="phone" type="tel" autocomplete="tel" maxlength="80"></x-webkernel-platform::input></x-webkernel-platform::input.wrapper>
                        </label>
                    </div>
                    <label for="{{ $contactId }}-message" class="nm-contact__field">How can we help?
                        <x-webkernel-platform::input.wrapper><textarea id="{{ $contactId }}-message" name="message" rows="5" minlength="12" maxlength="5000" required class="fi-input block w-full" data-contact-message></textarea></x-webkernel-platform::input.wrapper>
                    </label>
                    <label class="nm-contact__consent">
                        <x-webkernel-platform::input.checkbox name="privacy_consent" value="1" required aria-label="I agree to the privacy notice"></x-webkernel-platform::input.checkbox>
                        <span>I agree that Numerimondes may use these details to respond. See the <a href="{{ simple_site('studio', 'legal/privacy') }}">privacy notice</a>.</span>
                    </label>
                    <button type="submit" class="nm-contact__primary" data-contact-submit>Send message <span data-contact-submit-icon aria-hidden="true"></span></button>
                    <x-text tag="p" class="nm-contact__hint" role="status" data-contact-form-status hidden></x-text>
                </form>
                <noscript><x-text tag="p"><a href="{{ Crm::clientLoginUrl() }}">Sign in</a> · <a href="{{ Crm::clientRegistrationUrl() }}">Create a client account</a>@if (isset($companyChannels['whatsapp'])) · <a href="{{ $companyChannels['whatsapp'] }}">WhatsApp</a>@endif</x-text></noscript>
            </div>

            <div data-contact-view="success" @if (!$contactSuccess) hidden @endif>
                <div class="nm-contact__success" role="status">
                    <span class="nm-contact__success-icon" data-contact-success-icon aria-hidden="true"></span>
                    <x-text tag="h2">Message received</x-text>
                    <x-text tag="p">Thank you for getting in touch with Numerimondes.</x-text>
                    <button type="button" class="nm-contact__primary" data-contact-open="root">Back to contact options</button>
                </div>
            </div>
        </div>
        <footer class="nm-contact__footer" data-contact-footer hidden>
            <button type="button" data-contact-open="root" class="nm-contact__text-button">All contact options</button>
        </footer>
    </x-webkernel-platform::section>
</main>

<style>
.nm-contact-page { max-width: 820px; margin-inline: auto; padding: 9rem 0px 6rem; }
.nm-contact { --nc-bg: #fff; --nc-fg: #18181b; --nc-muted: #71717a; --nc-border: #e4e4e7; --nc-hover: #f4f4f5; --nc-primary: #18181b; --nc-primary-fg: #fff; --nc-wa: #16803d; --nc-wa-hover: #116b32; --nc-error: #b91c1c; --nc-error-bg: #fef2f2; width: min(100%, 520px); margin-inline: auto; box-sizing: border-box; border: 1px solid var(--nc-border); border-radius: 12px; background: var(--nc-bg); color: var(--nc-fg); font: inherit; font-size: 14px; box-shadow: 0 1px 2px rgb(0 0 0 / .04); }
:is(.dark, [data-theme="dark"]) .nm-contact { --nc-bg: #18181b; --nc-fg: #fafafa; --nc-muted: #a1a1aa; --nc-border: #3f3f46; --nc-hover: #27272a; --nc-primary: #fafafa; --nc-primary-fg: #18181b; --nc-wa: #4ade80; --nc-wa-hover: #86efac; --nc-error: #fca5a5; --nc-error-bg: #3f1d1d; }
.nm-contact *, .nm-contact *::before, .nm-contact *::after { box-sizing: border-box; }
.nm-contact [hidden] { display: none !important; }
.nm-contact :is(button, a, input, textarea):focus-visible { outline: 2px solid var(--nc-muted); outline-offset: 3px; }
.nm-contact__header { display: flex; align-items: flex-start; gap: 12px; padding: 22px 22px 18px; border-bottom: 1px solid var(--nc-border); }
.nm-contact__heading { flex: 1; min-width: 0; }
.nm-contact__title { font: inherit; font-weight: 650; font-size: 20px; letter-spacing: -.035em; line-height: 1.25; margin: 0; outline: none; }
.nm-contact__description { color: var(--nc-muted); font-size: 13px; line-height: 1.5; margin: 5px 0 0; }
.nm-contact__back { display: grid; place-items: center; width: 34px; height: 34px; margin-top: -3px; flex: 0 0 34px; border: 1px solid var(--nc-border); border-radius: 7px; background: transparent; color: inherit; cursor: pointer; }
.nm-contact__back:hover { background: var(--nc-hover); }
.nm-contact__body { padding: 6px 12px; }
.nm-contact__list { display: grid; }
.nm-contact svg { width: 19px; height: 19px; display: block; flex-shrink: 0; }
.nm-contact__group { color: var(--nc-muted); font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; margin: 0; padding: 15px 10px 5px; border-top: 1px solid var(--nc-border); }
.nm-contact__group:first-child { border-top: 0; padding-top: 10px; }
.nm-contact__search { display: flex; align-items: center; gap: 9px; margin: 10px 10px 6px; border: 1px solid var(--nc-border); border-radius: 7px; padding: 0 10px; color: var(--nc-muted); }
.nm-contact__search input { color: var(--nc-fg); background: transparent; border: 0; width: 100%; min-width: 0; padding: 10px 0; font: inherit; }
.nm-contact__search input:focus-visible { outline: none; }
.nm-contact__search:focus-within { outline: 2px solid var(--nc-muted); outline-offset: 2px; }
.nm-contact__empty { padding: 22px 10px; margin: 0; color: var(--nc-muted); text-align: center; font-size: 13px; }
.nm-contact__identity { display: flex; gap: 13px; align-items: flex-start; padding: 16px 10px; border-bottom: 1px solid var(--nc-border); }
.nm-contact__avatar { display: grid; place-items: center; width: 44px; height: 44px; flex: 0 0 44px; border: 1px solid var(--nc-border); border-radius: 50%; background: var(--nc-hover); }
.nm-contact__avatar svg { width: 22px; height: 22px; }
.nm-contact__identity-copy { flex: 1; min-width: 0; }
.nm-contact__identity-name { font-weight: 600; margin: 0 0 3px; font-size: 15px; }
.nm-contact__identity-description, .nm-contact__identity-country { margin: 0; color: var(--nc-muted); font-size: 13px; line-height: 1.5; }
.nm-contact__identity-country { margin-top: 4px; }
.nm-contact__compose, .nm-contact__form { display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px; min-width: 0; padding: 15px 10px 16px; }
.nm-contact__compose label, .nm-contact__field { min-width: 0; font-size: 13px; font-weight: 500; }
.nm-contact__compose label span, .nm-contact__field small { color: var(--nc-muted); font-size: 11px; font-weight: 400; margin-left: 4px; }
.nm-contact__fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 12px; }
.nm-contact__field { display: grid; gap: 6px; min-width: 0; }
.nm-contact textarea { padding: 0.5rem;display: block; width: 100%; min-width: 0; max-width: 100%; min-height: 110px; resize: vertical; }
.nm-contact .fi-input-wrp { width: 100%; min-width: 0; }
.nm-contact .fi-input-wrp-content-ctn { width: 100%; min-width: 0; }
.nm-contact .fi-input-wrp :is(input, textarea):focus-visible { outline: none; }
.nm-contact__compose textarea { min-height: 76px; }
.nm-contact__consent { display: flex; align-items: flex-start; gap: 9px; font-size: 12px; line-height: 1.5; color: var(--nc-muted); }
.nm-contact__consent input { flex-shrink: 0; margin-top: 2px; }
.nm-contact__consent a { color: inherit; text-decoration: underline; }
.nm-contact__primary { display: flex; align-items: center; justify-content: center; gap: 9px; min-height: 40px; width: 100%; border-radius: 7px; padding: 9px 14px; border: 1px solid transparent; background: var(--nc-primary); color: var(--nc-primary-fg); font: inherit; font-weight: 550; text-decoration: none; cursor: pointer; }
.nm-contact__primary:hover { opacity: .9; color: var(--nc-primary-fg); text-decoration: none; }
.nm-contact__primary:disabled { opacity: .55; cursor: wait; }
.nm-contact__primary--whatsapp { background: #16803d; color: #fff; }
.nm-contact__primary--whatsapp:hover { background: #116b32; color: #fff; opacity: 1; }
.nm-contact__primary svg { width: 16px; height: 16px; }
.nm-contact__hint { margin: 0; font-size: 12px; line-height: 1.5; color: var(--nc-muted); text-align: center; }
.nm-contact__alert { margin: 10px 10px 0; padding: 10px 12px; border: 1px solid var(--nc-error); border-radius: 7px; background: var(--nc-error-bg); color: var(--nc-error); font-size: 13px; }
.nm-contact__local-storage-note { margin: 10px 10px 0; color: var(--nc-muted); font-size: 11px; line-height: 1.5; }
.nm-contact__local-storage-note a { color: inherit; text-decoration: underline; text-underline-offset: 2px; }
.nm-contact__footer { padding: 11px 22px; border-top: 1px solid var(--nc-border); }
.nm-contact__text-button { border: 0; padding: 3px 0; background: transparent; color: var(--nc-muted); font: inherit; font-size: 12px; cursor: pointer; }
.nm-contact__text-button:hover { color: var(--nc-fg); text-decoration: underline; }
.nm-contact__success { display: grid; justify-items: center; gap: 12px; text-align: center; padding: 28px 10px 20px; }
.nm-contact__success-icon { display: grid; place-items: center; width: 48px; height: 48px; border: 1px solid var(--nc-border); border-radius: 50%; background: var(--nc-hover); }
.nm-contact__success h2 { font-size: 19px; font-weight: 600; margin: 0; }
.nm-contact__success p { color: var(--nc-muted); margin: 0 0 10px; }
.nm-contact__trap { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
@media (max-width: 420px) { .nm-contact__fields { grid-template-columns: 1fr; } .nm-contact__header { padding-inline: 17px; } .nm-contact__body { padding-inline: 8px; } .nm-contact__footer { padding-inline: 17px; } }
</style>

<span hidden data-contact-icon-bank aria-hidden="true">
    @foreach (['mail','message-circle','send','linkedin','phone','send-horizontal','users-round','globe-2','building-2','user-round','log-in','user-round-plus','life-buoy','chevron-right','arrow-up-right','link','check','search','arrow-left'] as $contactIcon)
        <span data-contact-icon="{{ $contactIcon }}">{!! icon($contactIcon, set: 'lucide', width: 19, height: 19, attributes: ['aria-hidden' => true]) !!}</span>
    @endforeach
</span>

<script>
(() => {
    const iconNames = { message:'mail', email:'mail', whatsapp:'message-circle', linkedin:'linkedin', phone:'phone', telegram:'send-horizontal', teams:'users-round', globe:'globe-2', company:'building-2', person:'user-round', account:'user-round', login:'log-in', 'user-plus':'user-round-plus', support:'life-buoy', next:'chevron-right', external:'arrow-up-right', send:'send', check:'check', link:'link' };
    const cloneIcon = name => {
        const key = iconNames[name] || name;
        const source = document.querySelector(`[data-contact-icon="${CSS.escape(key)}"] svg`) || document.querySelector('[data-contact-icon="link"] svg');
        return source ? source.cloneNode(true) : document.createElement('span');
    };
    const element = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text != null) node.textContent = text;
        return node;
    };
    const init = component => {
        if (component.dataset.contactReady) return;
        const $ = selector => component.querySelector(selector);
        const config = JSON.parse($('[data-contact-config]').textContent);
        const channels = config.channels;
        const recipients = config.recipients;
        const header = $('[data-contact-header]');
        const title = $('[data-contact-title]');
        const description = $('[data-contact-description]');
        const back = $('[data-contact-back]');
        const footer = $('[data-contact-footer]');
        const search = $('[data-contact-search]');
        const form = $('[data-contact-form]');
        const submit = $('[data-contact-submit]');
        const status = $('[data-contact-form-status]');
        const draft = $('[data-contact-draft]');
        const waLink = $('[data-contact-whatsapp-link]');
        const history = [];
        const root = { view: 'root' };
        const stateCookieName = 'nm_contact_ui_state';
        const draftStorageKey = 'nm_contact_draft_v1';
        const draftFieldNames = ['name', 'email', 'company', 'phone', 'message'];
        let state = root;
        let submitting = false;
        const normalizeState = candidate => {
            if (!candidate || typeof candidate !== 'object') return null;
            if (candidate.view === 'root' || candidate.view === 'account') return { view: candidate.view };
            if (candidate.view === 'message') return { view: 'message', ...(candidate.accountHelp === true ? { accountHelp: true } : {}) };
            if (candidate.view === 'directory') {
                if (typeof candidate.channel === 'string' && channels[candidate.channel]) return { view: 'directory', channel: candidate.channel };
                if (candidate.regional === true) return { view: 'directory', regional: true };
                return null;
            }
            if (candidate.view === 'recipient') {
                const person = recipients.find(item => item.id === candidate.id);
                if (!person) return null;
                if (typeof candidate.channel === 'string' && channels[candidate.channel] && person.channels[candidate.channel]) {
                    return { view: 'recipient', id: person.id, channel: candidate.channel };
                }
                if (!candidate.channel) return { view: 'recipient', id: person.id };
            }
            return null;
        };
        const clearStateCookie = () => {
            try {
                document.cookie = `${stateCookieName}=; Path=/; Max-Age=0; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
            } catch (_error) {
                // Contact remains usable when cookies are unavailable.
            }
        };
        const readStateCookie = () => {
            const cookie = document.cookie.split('; ').find(item => item.startsWith(`${stateCookieName}=`));
            if (!cookie) return null;
            try {
                const stored = JSON.parse(decodeURIComponent(cookie.slice(stateCookieName.length + 1)));
                const restoredState = normalizeState(stored.state);
                if (!restoredState) {
                    clearStateCookie();
                    return null;
                }
                const restoredHistory = Array.isArray(stored.history)
                    ? stored.history.map(normalizeState).filter(Boolean).slice(-8)
                    : [];
                return { state: restoredState, history: restoredHistory };
            } catch (_error) {
                clearStateCookie();
                return null;
            }
        };
        const persistState = () => {
            if (state.view === 'success') {
                clearStateCookie();
                return;
            }
            const value = encodeURIComponent(JSON.stringify({ state, history: history.slice(-8) }));
            try {
                document.cookie = `${stateCookieName}=${value}; Path=/; Max-Age=2592000; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
            } catch (_error) {
                // Contact remains usable when cookies are unavailable.
            }
        };
        const readLocalDraft = () => {
            try {
                const value = localStorage.getItem(draftStorageKey);
                return value ? JSON.parse(value) : null;
            } catch (_error) {
                return null;
            }
        };
        const persistLocalDraft = () => {
            const fields = {};
            for (const name of draftFieldNames) {
                const field = form.elements.namedItem(name);
                if (field && typeof field.value === 'string') fields[name] = field.value;
            }
            try {
                localStorage.setItem(draftStorageKey, JSON.stringify({
                    fields,
                    whatsappText: draft.value,
                    whatsappRecipient: draft.dataset.recipient || null,
                }));
            } catch (_error) {
                // Contact remains usable when browser storage is unavailable.
            }
        };
        const restoreLocalDraft = stored => {
            if (!stored || typeof stored !== 'object') return;
            for (const name of draftFieldNames) {
                const field = form.elements.namedItem(name);
                const value = stored.fields?.[name];
                if (field && typeof value === 'string') field.value = value.slice(0, field.maxLength > 0 ? field.maxLength : value.length);
            }
            if (typeof stored.whatsappText === 'string') draft.value = stored.whatsappText.slice(0, draft.maxLength);
            if (typeof stored.whatsappRecipient === 'string') draft.dataset.recipient = stored.whatsappRecipient;
        };
        const clearLocalDraft = () => {
            try {
                localStorage.removeItem(draftStorageKey);
            } catch (_error) {
                // Ignore browser storage restrictions.
            }
        };
        const personIcon = person => person.kind === 'company' ? 'company' : 'person';
        const isWeb = url => /^https:\/\//i.test(url);
        const row = ({ icon, label, detail, onClick, href }) => {
            const templateNode = component.querySelector(`[data-contact-account-list] ${href ? 'a' : 'button'}.nm-card-item`);
            const node = templateNode.cloneNode(true);
            node.removeAttribute('data-contact-open');
            if (href) {
                node.href = href;
                node.removeAttribute('target');
                node.removeAttribute('rel');
                if (isWeb(href)) { node.target = '_blank'; node.rel = 'noopener noreferrer'; }
            } else {
                node.type = 'button';
                node.addEventListener('click', onClick);
            }
            const glyph = node.querySelector('.nm-card-item__icon') || element('span', 'nm-card-item__icon');
            glyph.replaceChildren(cloneIcon(icon));
            const titleNode = node.querySelector('[data-card-item-title]') || element('strong', '', label);
            titleNode.textContent = label;
            const copy = node.querySelector('.nm-card-item__copy') || element('span', 'nm-card-item__copy');
            let descriptionNode = node.querySelector('[data-card-item-description]');
            if (detail) {
                if (descriptionNode) descriptionNode.textContent = detail;
                else {
                    const small = element('small', '', detail);
                    small.dataset.cardItemDescription = '';
                    descriptionNode = small;
                }
            } else descriptionNode?.remove();
            if (!titleNode.parentElement) copy.append(titleNode);
            if (descriptionNode && !descriptionNode.parentElement) copy.append(descriptionNode);
            const arrow = node.querySelector('.nm-card-item__end') || element('span', 'nm-card-item__end');
            arrow.replaceChildren(cloneIcon(href ? 'external' : 'next'));
            if (!glyph.parentElement) node.append(glyph);
            if (!copy.parentElement) node.append(copy);
            if (!arrow.parentElement) node.append(arrow);
            return node;
        };
        const group = label => element('p', 'nm-contact__group', label);
        const go = next => {
            if (submitting) return;
            history.push(state);
            state = next;
            persistState();
            render(true);
        };
        const reset = () => {
            if (submitting) return;
            history.length = 0;
            state = root;
            persistState();
            render(true);
        };
        const renderRoot = () => {
            const list = $('[data-contact-root-list]');
            list.replaceChildren();
            list.append(row({icon:'message', label:'Send a message', detail:'Write to our team using the contact form.', onClick:() => go({view:'message'})}));
            for (const [key, channel] of Object.entries(channels)) {
                list.append(row({icon:key, label:channel.label, detail:channel.description, onClick:() => go({view:'directory', channel:key})}));
            }
            if (recipients.some(person => person.country)) {
                list.append(row({icon:'globe', label:'Find a local contact', detail:'Browse our contacts by country or region.', onClick:() => go({view:'directory', regional:true})}));
            }
            list.append(group('Existing clients'));
            list.append(row({icon:'account', label:'Account management', detail:'Access your account or request assistance.', onClick:() => go({view:'account'})}));
        };
        const directoryPeople = () => recipients.filter(person =>
            (!state.channel || person.channels[state.channel]) && (!state.regional || person.country));
        const renderDirectory = () => {
            const list = $('[data-contact-directory-list]');
            const all = directoryPeople();
            const query = search.value.trim().toLocaleLowerCase();
            const matches = all.filter(person => [person.label, person.description, person.country?.label, person.country?.code].filter(Boolean).join(' ').toLocaleLowerCase().includes(query));
            list.replaceChildren();
            $('[data-contact-empty]').hidden = matches.length !== 0;
            const appendPerson = person => list.append(row({icon:personIcon(person), label:person.label, detail:person.description,
                onClick:() => go({view:'recipient', id:person.id, channel:state.channel})}));
            if (!state.regional) {
                const general = matches.filter(person => !person.country);
                if (general.length) { list.append(group('People and organisation')); general.forEach(appendPerson); }
            }
            const countries = new Map();
            for (const person of matches.filter(person => person.country)) {
                const label = person.country.label;
                if (!countries.has(label)) countries.set(label, []);
                countries.get(label).push(person);
            }
            [...countries.keys()].sort((a,b) => a.localeCompare(b)).forEach(label => {
                list.append(group(label));
                countries.get(label).forEach(appendPerson);
            });
            $('[data-contact-search-wrap]').hidden = !(state.regional || all.length > 5);
        };
        const updateWhatsAppLink = () => {
            const person = recipients.find(person => person.id === state.id);
            if (!person?.channels.whatsapp) return;
            const url = new URL(person.channels.whatsapp);
            const text = draft.value.trim();
            if (text) url.searchParams.set('text', text);
            waLink.href = url.href;
        };
        const renderRecipient = () => {
            const person = recipients.find(person => person.id === state.id);
            const list = $('[data-contact-recipient-list]');
            list.replaceChildren();
            $('[data-contact-recipient-icon]').replaceChildren(cloneIcon(personIcon(person)));
            $('[data-contact-recipient-name]').textContent = person.label;
            $('[data-contact-recipient-description]').textContent = person.description;
            const country = $('[data-contact-recipient-country]');
            country.hidden = !person.country;
            country.textContent = person.country?.label || '';
            const compose = $('[data-contact-whatsapp-compose]');
            compose.hidden = state.channel !== 'whatsapp';
            if (state.channel === 'whatsapp') {
                if (draft.dataset.recipient !== person.id) {
                    draft.value = '';
                    draft.dataset.recipient = person.id;
                    persistLocalDraft();
                }
                updateWhatsAppLink();
            } else {
                const available = state.channel ? [state.channel] : Object.keys(person.channels);
                for (const key of available) {
                    const channel = channels[key];
                    if (key === 'whatsapp') {
                        list.append(row({icon:key, label:channel.label, detail:channel.description,
                            onClick:() => go({view:'recipient', id:person.id, channel:key})}));
                    } else {
                        const address = key === 'phone' ? person.channels[key].slice(4) : key === 'email' ? person.channels[key].slice(7) : channel.description;
                        list.append(row({icon:key, label:channel.action, detail:address, href:person.channels[key]}));
                    }
                }
            }
            list.hidden = !list.childElementCount;
        };
        const render = (focus = false) => {
            const names = {
                root: ['Get in touch', 'Choose how you would like to reach us.'],
                directory: [state.channel ? channels[state.channel].label : 'Local contacts', 'Choose the person or team you would like to reach.'],
                recipient: [state.channel ? channels[state.channel].label : 'Contact details', 'Choose how to continue the conversation.'],
                account: ['Account management', 'Access your account or get help from our team.'],
                message: [state.accountHelp ? 'Account assistance' : 'Send a message', 'Your message will be sent to the Numerimondes team.'],
                success: ['Get in touch', 'Your message has been received.'],
            };
            const [heading, subtitle] = names[state.view];
            title.textContent = heading;
            description.textContent = subtitle;
            for (const view of component.querySelectorAll('[data-contact-view]')) view.hidden = view.dataset.contactView !== state.view;
            back.hidden = history.length === 0;
            footer.hidden = state.view === 'root' || state.view === 'success';
            if (state.view === 'directory') {
                if (search.dataset.scope !== (state.channel || 'regional')) { search.value = ''; search.dataset.scope = state.channel || 'regional'; }
                renderDirectory();
            }
            if (state.view === 'recipient') renderRecipient();
            if (state.view === 'message' && state.accountHelp && !form.elements.message.value.trim()) {
                form.elements.message.placeholder = 'Describe the problem with your account. Do not include your password.';
            } else { form.elements.message.placeholder = ''; }
            if (focus) title.focus({preventScroll:true});
        };
        $('[data-contact-submit-icon]').append(cloneIcon('send'));
        $('[data-contact-external-icon]').append(cloneIcon('external'));
        $('[data-contact-success-icon]').append(cloneIcon('check'));
        back.addEventListener('click', () => {
            if (!history.length || submitting) return;
            state = history.pop();
            persistState();
            render(true);
        });
        for (const node of component.querySelectorAll('[data-contact-open]')) node.addEventListener('click', () => {
            if (node.dataset.contactOpen === 'root') reset();
            if (node.dataset.contactOpen === 'account-help') go({view:'message', accountHelp:true});
        });
        search.addEventListener('input', renderDirectory);
        draft.addEventListener('input', () => {
            updateWhatsAppLink();
            persistLocalDraft();
        });
        form.addEventListener('input', persistLocalDraft);
        form.addEventListener('change', persistLocalDraft);
        form.addEventListener('submit', event => {
            if (submitting) { event.preventDefault(); return; }
            persistLocalDraft();
            persistState();
            submitting = true;
            submit.disabled = true;
            back.disabled = true;
            submit.textContent = 'Sending…';
            status.textContent = 'Sending your message.';
            status.hidden = false;
            form.setAttribute('aria-busy', 'true');
        });
        window.addEventListener('pageshow', event => {
            if (!event.persisted) return;
            submitting = false;
            submit.disabled = false;
            back.disabled = false;
            submit.replaceChildren(document.createTextNode('Send message '));
            const submitIcon = element('span'); submitIcon.append(cloneIcon('send')); submit.append(submitIcon);
            status.hidden = true;
            form.removeAttribute('aria-busy');
        });
        renderRoot();
        if (config.initial === 'success') {
            clearLocalDraft();
            clearStateCookie();
            history.push(root);
            state = {view: 'success'};
        } else {
            restoreLocalDraft(readLocalDraft());
            if (config.initial !== 'root') {
                const storedState = readStateCookie();
                if (config.initial === 'message' && storedState?.state.view === 'message') {
                    history.push(...storedState.history);
                    state = storedState.state;
                    if (history.length === 0) history.push(root);
                } else {
                    history.push(root);
                    state = {view:config.initial};
                }
                persistState();
            } else {
                const storedState = readStateCookie();
                if (storedState) {
                    history.push(...storedState.history);
                    state = storedState.state;
                    if (state.view !== 'root' && history.length === 0) history.push(root);
                }
            }
        }
        header.hidden = false;
        render();
        component.dataset.contactReady = 'true';
    };
    document.querySelectorAll('[data-nm-contact]').forEach(init);
})();
</script>
</x-studio::page>
