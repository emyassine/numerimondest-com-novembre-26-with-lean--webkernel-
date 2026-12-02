@php
use App\Studio\Integration\Crm\Crm;
use Webkernel\Session\Session;

    $studioConfig = config('nm-studio', []);
    $contactError = Session::get('numerimondes.service_inquiry.error');
    $contactErrorMessage = match ($contactError) {
        'invalid' => 'Please check the required fields and try again.',
        'delivery' => 'Your message could not be sent. Try WhatsApp or sign in to your client account.',
        default => '',
    };
    $whatsappNumber = preg_replace('/\D+/', '', (string) ($studioConfig['contact']['phone']['display'] ?? ''));
@endphp

<x-studio::page title="Contact — Numerimondes" description="Contact Numerimondes about a project, a partnership or a technical discussion.">
<main class="nm-page nm-contact-page" style="max-width:820px;margin:0 auto;padding-top:9rem;padding-bottom:6rem">

    <x-webkernel-platform::section heading="Send a message" :compact="true" class="nm-contact-section">
        <p class="mb-5">Share a few details and choose how you’d like to continue. A client account lets you follow your support tickets.</p>

        @if ($contactErrorMessage !== '')
            <p class="mb-4 rounded-md border border-danger-300 bg-danger-50 p-3 text-sm text-danger-700" role="alert">{{ $contactErrorMessage }}</p>
        @endif

        <form id="nm-contact-form" action="{{ simple_site('studio', 'service-inquiry') }}" method="post" class="grid gap-4">
            @csrf
            <input type="hidden" name="return_to" value="contact">
            <label class="nm-contact-trap" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label for="contact-name" class="grid gap-1.5 text-sm">Name
                    <x-webkernel-platform::input.wrapper>
                        <x-webkernel-platform::input id="contact-name" name="name" autocomplete="name" maxlength="120" required aria-label="Name"></x-webkernel-platform::input>
                    </x-webkernel-platform::input.wrapper>
                </label>
                <label for="contact-email" class="grid gap-1.5 text-sm">Email
                    <x-webkernel-platform::input.wrapper>
                        <x-webkernel-platform::input id="contact-email" name="email" type="email" autocomplete="email" maxlength="254" required aria-label="Email"></x-webkernel-platform::input>
                    </x-webkernel-platform::input.wrapper>
                </label>
                <label for="contact-company" class="grid gap-1.5 text-sm">Company <span class="text-secondary">Optional</span>
                    <x-webkernel-platform::input.wrapper>
                        <x-webkernel-platform::input id="contact-company" name="company" autocomplete="organization" maxlength="160" aria-label="Company"></x-webkernel-platform::input>
                    </x-webkernel-platform::input.wrapper>
                </label>
                <label for="contact-phone" class="grid gap-1.5 text-sm">Phone <span class="text-secondary">Optional</span>
                    <x-webkernel-platform::input.wrapper>
                        <x-webkernel-platform::input id="contact-phone" name="phone" type="tel" autocomplete="tel" maxlength="80" aria-label="Phone"></x-webkernel-platform::input>
                    </x-webkernel-platform::input.wrapper>
                </label>
            </div>

            <label for="contact-message" class="grid gap-1.5 text-sm">How can we help?
                <x-webkernel-platform::input.wrapper>
                    <textarea id="contact-message" name="message" rows="5" minlength="12" maxlength="5000" required class="fi-input block w-full" aria-label="How can we help?"></textarea>
                </x-webkernel-platform::input.wrapper>
            </label>

            <label class="flex items-start gap-2 text-sm">
                <x-webkernel-platform::input.checkbox name="privacy_consent" value="1" required aria-label="I agree to the privacy notice"></x-webkernel-platform::input.checkbox>
                <span>I agree that Numerimondes may use these details to respond. See the <a class="underline" href="{{ simple_site('studio', 'privacy') }}">privacy notice</a>.</span>
            </label>

            <div class="flex flex-wrap items-center gap-3 pt-1">
                <x-webkernel-platform::button type="submit" color="primary">Send to our team</x-webkernel-platform::button>
                <x-webkernel-platform::button type="button" color="gray" outlined id="nm-contact-whatsapp">Continue on WhatsApp</x-webkernel-platform::button>
            </div>
        </form>

        <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-2 border-t pt-4 text-sm">
            <span>Want to track your tickets?</span>
            <a class="underline" href="{{ Crm::clientLoginUrl() }}" target="_blank" rel="noreferrer">Sign in</a>
            <a class="underline" href="{{ Crm::clientRegistrationUrl() }}" target="_blank" rel="noreferrer">Create a client account</a>
        </div>
    </x-webkernel-platform::section>
</main>

<style>
.nm-contact-trap { position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%); }
.nm-contact-section textarea { min-height:130px; resize:vertical; }
</style>
<script>
(() => {
    const form = document.getElementById('nm-contact-form');
    const button = document.getElementById('nm-contact-whatsapp');
    if (!form || !button) return;

    button.addEventListener('click', () => {
        if (!form.reportValidity()) return;

        const data = new FormData(form);
        const message = [
            'Hello Numerimondes, I would like to get in touch.',
            `Name: ${data.get('name')}`,
            `Email: ${data.get('email')}`,
            data.get('company') ? `Company: ${data.get('company')}` : '',
            data.get('phone') ? `Phone: ${data.get('phone')}` : '',
            '',
            String(data.get('message') || ''),
        ].filter(Boolean).join('\n');

        window.open(`https://wa.me/{{ $whatsappNumber }}?text=${encodeURIComponent(message)}`, '_blank', 'noopener,noreferrer');
    });
})();
</script>
</x-studio::page>
