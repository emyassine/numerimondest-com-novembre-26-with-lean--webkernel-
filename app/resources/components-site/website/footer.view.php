@props([
    'company' => [],
    'items' => [],
])

<style>
.nm-footer {
  width: 100%;
  padding: 32px 50px;
  display: grid;
  grid-template-columns: 1fr;
  align-items: center;
  justify-items: center;
  gap: 20px;
}

.nm-footer-links {
	display: flex; flex-wrap: wrap; justify-content: center;
	column-gap: 22px; row-gap: 10px; align-items: center;
}

.nm-footer-links a,
.nm-footer-email,
.nm-footer-privacy,
.nm-footer-copy {
  color: color-mix(in srgb, var(--text-secondary, #475569) 82%, var(--text-primary, #111) 18%);
  font: 400 .625rem/1.5 var(--nm-text-font, "Timeless Sans", ui-sans-serif, system-ui, sans-serif);
  letter-spacing: .07em;
  text-decoration: none;
  text-transform: uppercase;
}

.nm-footer-links a:hover,
.nm-footer-email:hover,
.nm-footer-privacy:hover { opacity: .56; }

.nm-footer-copy {
  font: 400 .6875rem/1.6 var(--nm-text-font, "Timeless Sans", ui-sans-serif, system-ui, sans-serif);
  text-align: center;
}
.nm-footer-email, .nm-footer-privacy { justify-self: center; text-align: center; }

@media (max-width: 700px) {
  .nm-footer { padding: 28px 20px; gap: 16px; }
  .nm-footer-links { column-gap: 16px; row-gap: 9px; }
}
</style>

<div>
    @fragment('studio.footer')
    <footer class="nm-footer" id="contact" style="margin-top:5rem;">
        <span class="nm-footer-copy" style="margin-bottom:0rem;">
            (c) {{ $company['name'] ?? '' }} - {{ $company['location'] ?? '' }} - Server Build: <span id="server-time">n/a</span> - Document response time: <span id="request-time">measuring...</span>
        </span>
        <div class="nm-footer-links">
            @foreach ($items as $item)
                <a href="{{ $item['href'] }}" class="{{ $item['class'] ?? '' }}" @if ($item['data_open_privacy_settings'] ?? false) x-data x-on:click.prevent="$dispatch('open-modal', { id: 'nm-privacy-settings-modal' })" @endif @if ($item['external'] ?? false) target="_blank" rel="noreferrer" @endif>{{ $item['label'] }}</a>
            @endforeach
        </div>
    </footer>
    @endfragment

    <script nonce="{{ $csp_nonce }}">
        document.addEventListener('DOMContentLoaded', () => {
            const navigation = performance.getEntriesByType('navigation')[0];
            if (!navigation || navigation.responseEnd <= 0) return;
            const format = (milliseconds) => milliseconds.toFixed(2).replace('.', ',') + ' ms';
            const documentTime = document.getElementById('request-time');
            const serverTime = document.getElementById('server-time');
            if (documentTime) documentTime.textContent = format(navigation.responseEnd - navigation.startTime);
            const appTiming = (navigation.serverTiming || []).find((entry) => entry.name === 'app');
            if (serverTime && appTiming) serverTime.textContent = format(appTiming.duration);
        });
    </script>
</div>
