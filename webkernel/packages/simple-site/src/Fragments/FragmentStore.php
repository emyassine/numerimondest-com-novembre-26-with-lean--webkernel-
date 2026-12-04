<?php declare(strict_types=1);
namespace Webkernel\SimpleSite\Fragments;

/** Data-only cache, independent of the general repository flush domain. */
final class FragmentStore
{
    private array $locks = [];
    public array $metrics = ['hit'=>0, 'miss'=>0, 'timeout'=>0, 'write_failure'=>0, 'lookup_ms'=>0.0, 'write_ms'=>0.0];
    public function __construct(private string $root, private int $waitMilliseconds = 50, private int $ttl = 86400, private int $budgetBytes = 67108864) {}
    private function directory(FragmentKey $key): string { return $this->root.'/'.hash('sha256', $key->generation).'/fragments/'.hash('sha256', $key->site); }
    private function read(FragmentKey $key): ?string
    {
        $path = $this->directory($key).'/'.$key->hash().'.json';
        $raw = @file_get_contents($path);
        $entry = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($entry) || ($entry['schema']??null)!==1 || ($entry['key']??null)!==$key->hash() || !is_int($entry['expires']??null) || $entry['expires']<time() || !is_string($entry['html']??null) || !is_string($entry['checksum']??null) || !hash_equals($entry['checksum'], hash('sha256', $entry['html']))) return null;
        return $entry['html'];
    }
    /** A miss acquires a producer lease; callers must publish or abort in finally. */
    public function lookup(FragmentKey $key): ?string
    {
        $startedAt = $this->profiling() ? hrtime(true) : 0;
        $hit = $this->read($key);
        if ($hit!==null) { if ($this->profiling()) ++$this->metrics['hit']; $this->record('hit', $key, $startedAt); return $hit; }
        if ($this->profiling()) ++$this->metrics['miss'];
        $directory = $this->directory($key);
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) { $this->record('miss', $key, $startedAt); return null; }
        $lock = @fopen($directory.'/'.$key->hash().'.lock', 'c');
        if ($lock===false) { $this->record('miss', $key, $startedAt); return null; }
        $deadline = hrtime(true)+max(0,$this->waitMilliseconds)*1000000;
        do {
            if (@flock($lock, LOCK_EX|LOCK_NB)) {
                $hit = $this->read($key);
                if ($hit!==null) { flock($lock,LOCK_UN); fclose($lock); if ($this->profiling()) ++$this->metrics['hit']; $this->record('hit', $key, $startedAt); return $hit; }
                $this->locks[$key->hash()]=$lock;
                $this->record('miss', $key, $startedAt);
                return null;
            }
            if (hrtime(true)>=$deadline) break;
            usleep(1000);
        } while (true);
        fclose($lock); if ($this->profiling()) ++$this->metrics['timeout']; $this->record('timeout', $key, $startedAt); return null;
    }
    public function publish(FragmentKey $key, string $html): void
    {
        if (!isset($this->locks[$key->hash()])) return;
        $startedAt = $this->profiling() ? hrtime(true) : 0;
        $temporary = null;
        try {
            $directory=$this->directory($key);
            $payload=json_encode(['schema'=>1,'key'=>$key->hash(),'site'=>$key->site,'generation'=>$key->generation,'locale'=>$key->locale,'name'=>$key->name,'variants'=>$key->variants,'expires'=>time()+$this->ttl,'html'=>$html,'checksum'=>hash('sha256',$html)], JSON_THROW_ON_ERROR);
            if (strlen($payload)>$this->budgetBytes) { if ($this->profiling()) ++$this->metrics['write_failure']; $this->recordMetric('write_failure', $key, 1); return; }
            $this->cleanup($directory, strlen($payload), $key->site);
            $temporary=@tempnam($directory,'.fragment-');
            if (!is_string($temporary) || @file_put_contents($temporary,$payload)!==strlen($payload) || !@rename($temporary,$directory.'/'.$key->hash().'.json')) { if ($this->profiling()) ++$this->metrics['write_failure']; $this->recordMetric('write_failure', $key, 1); }
        } catch (\Throwable) { if ($this->profiling()) ++$this->metrics['write_failure']; $this->recordMetric('write_failure', $key, 1); }
        finally { if ($this->profiling()) { $elapsed=(hrtime(true)-$startedAt)/1e6; $this->metrics['write_ms'] += $elapsed; $this->recordMetric('write_ms', $key, $elapsed); } if (is_string($temporary) && is_file($temporary)) @unlink($temporary); $this->abort($key); }
    }
    public function abort(FragmentKey $key): void { $hash=$key->hash(); if (isset($this->locks[$hash])) { @flock($this->locks[$hash],LOCK_UN); @fclose($this->locks[$hash]); unset($this->locks[$hash]); } }
    private function cleanup(string $directory, int $incoming, string $site): void
    {
        $siteHash=hash('sha256',$site); $files=glob($this->root.'/*/fragments/'.$siteHash.'/*.json')?:[]; $total=$incoming; $ages=[];
        foreach ($files as $file) { $total+=(int)@filesize($file); $ages[$file]=(int)@filemtime($file); }
        asort($ages);
        foreach ($ages as $file=>$age) {
            if ($age+$this->ttl>=time() && $total<=$this->budgetBytes) continue;
            $lock=@fopen(substr($file,0,-5).'.lock','c');
            if ($lock===false) continue;
            if (@flock($lock,LOCK_EX|LOCK_NB)) { $size=(int)@filesize($file); if (@unlink($file)) $total-=$size; @flock($lock,LOCK_UN); }
            @fclose($lock);
        }
    }
    public function clear(string $site, ?string $prefix=null): int
    {
        $count=0;
        foreach (glob($this->root.'/*/fragments/'.hash('sha256',$site).'/*.json')?:[] as $file) {
            $entry=json_decode((string)@file_get_contents($file),true);
            if ($prefix===null || (is_array($entry) && str_starts_with((string)($entry['name']??''),$prefix))) { if (@unlink($file)) ++$count; }
        }
        return $count;
    }
    private function record(string $outcome, FragmentKey $key, int $startedAt): void
    {
        if (!$this->profiling()) return;
        $elapsed = (hrtime(true)-$startedAt)/1e6;
        $this->metrics['lookup_ms'] += $elapsed;
        $this->recordMetric($outcome, $key, 1);
        $this->recordMetric('lookup_ms', $key, $elapsed);
    }
    private function recordMetric(string $metric, FragmentKey $key, float|int $value): void
    {
        if (!$this->profiling()) return;
        $name = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $key->name) ?? 'unknown';
        $name = substr($name, 0, 96);
        $GLOBALS['webkernel_fragment_metrics'][$name][$metric] = ($GLOBALS['webkernel_fragment_metrics'][$name][$metric] ?? 0) + $value;
    }
    private function profiling(): bool { return (getenv('WEBKERNEL_PROFILE_REQUEST') ?: '') === '1'; }
    public function __destruct() { foreach ($this->locks as $lock) { @flock($lock, LOCK_UN); @fclose($lock); } }
}
