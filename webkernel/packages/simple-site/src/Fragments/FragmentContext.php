<?php declare(strict_types=1);
namespace Webkernel\SimpleSite\Fragments;

final class FragmentContext
{
    private array $renderStartedAt = [];
    public function __construct(private ?FragmentStore $store=null, private string $site='dynamic', private string $generation='dynamic', private string $locale='en', private array $disabled=[], private array $revisions=[]) {}
    public function key(string $name, array $variants=[]): FragmentKey { return new FragmentKey($this->site,$this->generation,$this->locale,$name,array_replace($this->revisions,$variants)); }
    private function disabled(FragmentKey $key): bool
    {
        $siteSwitch = 'WEBKERNEL_DISABLE_FRAGMENTS_'.strtoupper(preg_replace('/[^a-zA-Z0-9]+/', '_', $this->site) ?? '');
        $fragmentSwitch = 'WEBKERNEL_DISABLE_FRAGMENT_'.strtoupper(preg_replace('/[^a-zA-Z0-9]+/', '_', $this->site.'_'.$key->name) ?? '');

        return getenv('WEBKERNEL_DISABLE_FRAGMENTS') === '1'
            || getenv($siteSwitch) === '1'
            || getenv($fragmentSwitch) === '1'
            || in_array($key->name, $this->disabled, true);
    }
    public function lookup(FragmentKey $key): ?string { return $this->store!==null && !$this->disabled($key) ? $this->store->lookup($key) : null; }
    public function publish(FragmentKey $key,string $html): void { if (!$this->disabled($key)) $this->store?->publish($key,$html); }
    public function beginRender(FragmentKey $key): void { $this->renderStartedAt[$key->hash()] = hrtime(true); }
    public function endRender(FragmentKey $key): void { $this->recordRender($key); }
    public function abort(FragmentKey $key): void { $this->recordRender($key); $this->store?->abort($key); }
    private function recordRender(FragmentKey $key): void
    {
        $hash = $key->hash();
        if (!isset($this->renderStartedAt[$hash])) return;
        $elapsed = (hrtime(true)-$this->renderStartedAt[$hash])/1e6;
        unset($this->renderStartedAt[$hash]);
        $label = substr(preg_replace('/[^a-zA-Z0-9_.-]/', '_', $key->name) ?? 'unknown', 0, 96);
        $GLOBALS['webkernel_fragment_metrics'][$label]['render_ms'] = ($GLOBALS['webkernel_fragment_metrics'][$label]['render_ms'] ?? 0) + $elapsed;
        $GLOBALS['webkernel_fragment_metrics'][$label]['render_on_miss'] = ($GLOBALS['webkernel_fragment_metrics'][$label]['render_on_miss'] ?? 0) + 1;
    }
}
