@php
    $studioConfig = config('nm-studio', []);
    $contactError = \Webkernel\Session\Session::get('numerimondes.service_inquiry.error');
    $contactErrorMessage = match ($contactError) {
        'invalid' => 'Please review the required fields and consent, then submit again.',
        'pricing' => 'Your request could not be prepared. Please try again in a moment.',
        'delivery' => 'Your message could not be delivered. Please try again or contact us on WhatsApp.',
        default => '',
    };
@endphp

<x-studio::page title="Contact — Numerimondes" description="Contact Numerimondes about a project, a partnership or a technical discussion.">
<main class="nm-page nm-contact-page">
    <header class="nm-page-heading" style="min-height: 5vh !important; margin-top:10rem;"><h1 class="silky-ri">Contact</h1></header>
    <section class="nm-contact-form" aria-label="Contact Numerimondes" style="width:min(100%,760px);margin:0 auto 100px">
        <style>
            .nm-contact-form form { display:grid; gap:18px; }
            .nm-contact-form .nm-contact-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr)); gap:16px; }
            .nm-contact-form label { display:grid; gap:6px; font:400 11px/1.4 var(--nm-title); letter-spacing:.08em; text-transform:uppercase; }
            .nm-contact-form input,.nm-contact-form textarea { width:100%; min-height:44px; padding:10px 12px; border:1px solid var(--border-default,#cbd5e1); border-radius:var(--radius-md,.375rem); background:var(--surface-panel,#fff); color:var(--text-primary,var(--nm-ink)); font:400 14px/1.4 var(--nm-body); text-transform:none; letter-spacing:normal; }
            .nm-contact-form textarea { min-height:180px; resize:vertical; }
            .nm-contact-trap { position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%); }
            .nm-contact-error { margin:0 0 20px; padding:12px 14px; border:1px solid #b91c1c; color:#991b1b; background:#fef2f2; }
        </style>
        <p>Tell us a little about what you have in mind. Your message will be added to our CRM so our team can follow up.</p>
        @if ($contactErrorMessage !== '')
            <p class="nm-contact-error" role="alert">{{ $contactErrorMessage }}</p>
        @endif
        <form action="{{ simple_site('studio', 'service-inquiry') }}" method="post">
            @csrf
            <input type="hidden" name="return_to" value="contact">
            <label class="nm-contact-trap" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            <div class="nm-contact-grid">
                <label for="contact-name">Name <span aria-hidden="true">*</span><input id="contact-name" name="name" autocomplete="name" maxlength="120" required></label>
                <label for="contact-email">Email <span aria-hidden="true">*</span><input id="contact-email" name="email" type="email" autocomplete="email" maxlength="254" required></label>
                <label for="contact-company">Company<input id="contact-company" name="company" autocomplete="organization" maxlength="160"></label>
                <label for="contact-phone">Phone<input id="contact-phone" name="phone" type="tel" autocomplete="tel" maxlength="80"></label>
            </div>
            <label for="contact-message">How can we help? <span aria-hidden="true">*</span><textarea id="contact-message" name="message" minlength="12" maxlength="5000" required></textarea></label>
            <label style="display:flex;align-items:flex-start;gap:10px;text-transform:none;letter-spacing:normal"><input style="width:auto;min-height:auto;margin-top:3px" type="checkbox" name="privacy_consent" value="1" required><span>I agree that Numerimondes may use these details to respond to this enquiry. Read the <a href="{{ simple_site('studio', 'privacy') }}">privacy notice</a>.</span></label>
            <x-webkernel-platform::button type="submit" color="primary">Send message</x-webkernel-platform::button>
        </form>
        <p style="margin:24px 0 0">Prefer WhatsApp? <a href="{{ $studioConfig['contact']['whatsapp'] }}" target="_blank" rel="noreferrer">Message Numerimondes</a>.</p>
    </section>
</main>
</x-studio::page>
