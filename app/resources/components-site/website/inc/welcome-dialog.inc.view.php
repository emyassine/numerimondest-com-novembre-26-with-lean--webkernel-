<x-webkernel-platform::modal
    id="nm-welcome-dialog"
    heading="Welcome"
    description="Explore our work, find a service, or get in touch with our team."
    icon="heroicon-o-sparkles"
    width="md"
    close-button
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
    const root = () => document.getElementById(modalId);
    const openModal = () => {
        const modal = root();
        modal?.removeAttribute('x-cloak');
        const component = modal && (window.Alpine?.$data?.(modal) || modal._x_dataStack?.[0]);
        if (component && typeof component.open === 'function') {
            component.isOpen = true;
            component.open();
            return;
        }
        window.dispatchEvent(new CustomEvent('open-modal', { detail:{ id:modalId } }));
    };
    document.querySelectorAll('[data-welcome-complete]').forEach((link) => link.addEventListener('click', () => remember('completed')));
    window.addEventListener('modal-closed', (event) => {
        if (event.detail?.id === modalId) remember('dismissed');
    });
    document.querySelectorAll('[data-open-welcome]').forEach((link) => link.addEventListener('click', (event) => {
        event.preventDefault();
        openModal();
    }));
    document.addEventListener('alpine:initialized', () => {
        const state = cookieValue();
        if (location.hash === `#${modalId}` || !['dismissed', 'completed'].includes(state)) {
            openModal();
            if (location.search.includes('welcome-debug')) {
                const modal = root();
                const component = window.Alpine?.$data?.(modal) || modal?._x_dataStack?.[0];
                const output = document.createElement('pre');
                output.style.cssText = 'position:fixed;z-index:999999;inset:auto 1rem 1rem;padding:1rem;background:white;color:black;font:14px monospace';
                output.textContent = JSON.stringify({ state:component?.isOpen, cloak:modal?.hasAttribute('x-cloak'), display:modal ? getComputedStyle(modal).display : null }, null, 2);
                document.body.append(output);
            }
        }
    }, { once:true });
})();
</script>
