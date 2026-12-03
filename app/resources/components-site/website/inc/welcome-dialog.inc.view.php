<x-webkernel-platform::modal
    id="nm-welcome-dialog"
    heading="Welcome"
    description="Explore our work, find a service, or get in touch with our team."
    icon="heroicon-o-sparkles"
    width="md"
    close-button
    teleport="body"
>
    <nav class="nm-welcome-dialog__links" aria-label="Explore Numerimondes">
        <a href="{{ simple_site('studio', 'services') }}" data-welcome-complete>Explore services</a>
        <a href="{{ simple_site('studio', 'projects') }}" data-welcome-complete>View projects</a>
        <a href="{{ simple_site('studio', 'contact') }}" data-welcome-complete>Contact us</a>
    </nav>

    <x-slot name="footer">
        <x-webkernel-platform::button
            color="gray"
            outlined
            x-on:click="$dispatch('close-modal', { id: 'nm-welcome-dialog' })"
        >Continue to the website</x-webkernel-platform::button>
    </x-slot>
</x-webkernel-platform::modal>

<style>
.nm-welcome-dialog__links { display:grid; gap:.5rem; }
.nm-welcome-dialog__links a { padding:.75rem 0; border-bottom:1px solid var(--border-default,#d4d4d8); color:var(--text-primary,inherit); text-decoration:none; }
.nm-welcome-dialog__links a:hover { color:var(--text-accent,#2563eb); }
.nm-welcome-dialog__links a:focus-visible { outline:2px solid var(--focus,#2563eb); outline-offset:3px; }
</style>

<script>
(() => {
    const modalId = 'nm-welcome-dialog';
    const cookieName = 'nm_welcome_dialog';
    const cookieValue = () => document.cookie.split('; ').find((part) => part.startsWith(cookieName + '='))?.slice(cookieName.length + 1) || '';
    const remember = (state) => {
        document.cookie = `${cookieName}=${state}; Max-Age=15552000; Path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
    };
    const dispatch = (name) => document.dispatchEvent(new CustomEvent(name, { bubbles:true, detail:{ id:modalId } }));

    document.querySelectorAll('[data-open-welcome]').forEach((link) => link.addEventListener('click', (event) => {
        event.preventDefault();
        dispatch('open-modal');
    }));
    document.querySelectorAll('[data-welcome-complete]').forEach((link) => link.addEventListener('click', () => remember('completed')));
    window.addEventListener('modal-closed', (event) => {
        if (event.detail?.id === modalId) remember('dismissed');
    });

    const requestedByHash = location.hash === `#${modalId}`;
    if (requestedByHash || !['dismissed', 'completed'].includes(cookieValue())) {
        document.addEventListener('alpine:initialized', () => {
            dispatch('open-modal');
            if (requestedByHash) history.replaceState(null, '', location.pathname + location.search);
        }, { once:true });
    }
})();
</script>
