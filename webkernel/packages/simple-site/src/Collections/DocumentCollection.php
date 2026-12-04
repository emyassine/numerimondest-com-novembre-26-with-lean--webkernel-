<?php declare(strict_types=1);
namespace Webkernel\SimpleSite\Collections;
use InvalidArgumentException;
use Webkernel\View\Markdown;
/** Data-only artifacts. Content, configuration and renderer changes invalidate automatically. */
final class DocumentCollection
{
    public array $metrics = ['article_builds'=>0,'index_builds'=>0];
    public function __construct(private string $root, private string $cache, private array $documents, private array $locales, private string $fallback, private array $tokens = [], private string $site = 'default', private ?string $generation = null, private ?array $manifest = null, private bool $cacheEnabled = true, private bool $dynamicCache = false, private int $storageBudget = 67108864, private int $maxAge = 604800, private bool $readOnly = false, private string $collection = 'default')
    {
        if ($locales === [] || !in_array($fallback,$locales,true)) throw new InvalidArgumentException('Document fallback must be a supported locale.');
        foreach ($locales as $locale) {
            if (!is_string($locale) || preg_match('/\A[a-zA-Z][a-zA-Z0-9_-]*\z/', $locale) !== 1) throw new InvalidArgumentException('Document locales must be valid language identifiers.');
        }
        foreach ($documents as $id => $document) {
            if (!is_string($id) || preg_match('#\A[a-z0-9_/-]+\z#i', $id) !== 1 || preg_match('#(?:^|/)\.\.?(?:/|$)#', $id) === 1 || !is_array($document)) {
                throw new InvalidArgumentException('Document collection entries require safe, stable IDs and array metadata.');
            }
        }
    }
    private function sources(string $locale): array
    {
        if (!in_array($locale,$this->locales,true)) throw new InvalidArgumentException('Unsupported document locale.');
        $result=[]; $root=realpath($this->root);
        if ($this->manifest !== null && isset($this->manifest[$locale])) {
            $entries = $this->manifest[$locale];
            $valid = is_array($entries);
            if ($valid) foreach ($entries as $id => $entry) {
                $path = is_array($entry) ? realpath((string) ($entry['path'] ?? '')) : false;
                $sourceLocale = is_array($entry) ? ($entry['locale'] ?? null) : null;
                $revision = is_array($entry) ? ($entry['revision'] ?? null) : null;
                if (!is_string($id) || !array_key_exists($id, $this->documents)
                    || !is_string($path) || !is_string($root) || !str_starts_with($path, $root.DIRECTORY_SEPARATOR)
                    || !is_file($path) || !is_string($sourceLocale)
                    || !in_array($sourceLocale, [$locale, $this->fallback], true)
                    || !is_string($revision) || !hash_equals($revision, (string) hash_file('sha256', $path))) {
                    $valid = false;
                    break;
                }
                $result[$id] = ['path' => $path, 'locale' => $sourceLocale, 'revision' => $revision];
            }
            if ($valid) return $result;
            $result = [];
        }
        foreach ($this->documents as $id=>$document) {
            $content=$document['content'] ?? '';
            if (!is_string($content) || !preg_match('/\A[a-z0-9_\/-]+\.[a-z]{2,8}\.md\z/i',$content) || str_contains($content,'..')) continue;
            foreach (array_unique([$locale,$this->fallback]) as $sourceLocale) {
                $relative=preg_replace('/\.[a-z]{2,8}\.md$/i','.'.$sourceLocale.'.md',$content);
                $path=realpath($this->root.'/'.$relative);
                if ($root && $path && str_starts_with($path,$root.DIRECTORY_SEPARATOR) && is_file($path)) {
                    $result[$id]=['path'=>$path,'locale'=>$sourceLocale,'revision'=>hash_file('sha256',$path)]; break;
                }
            }
        }
        return $result;
    }
    public function manifest(): array
    {
        $manifest=[]; foreach ($this->locales as $locale) $manifest[$locale]=$this->sources($locale); return $manifest;
    }
    private function artifact(string $kind, array $inputs, callable $build): array
    {
        $profiling = $this->profiling();
        $startedAt = $profiling ? hrtime(true) : 0;
        if (!$this->cacheEnabled) return $this->buildArtifact($kind, $build, 'bypass');
        $key = hash('sha256', json_encode([
            2, $this->site, $this->collection, $kind, $inputs, $this->tokens, $this->documents,
            hash_file('sha256', __FILE__),
            hash_file('sha256', (new \ReflectionClass(Markdown::class))->getFileName()),
            hash_file('sha256', __DIR__.'/SectionBuilder.php'),
        ], JSON_THROW_ON_ERROR));
        $directory = $this->cache.'/'.hash('sha256', $this->site);
        $path = $directory.'/'.$key.'.json';
        $read = static function () use ($path): ?array {
            $raw = @file_get_contents($path);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($data) || ($data['schema'] ?? null) !== 2 || !is_array($data['value'] ?? null)) return null;
            $encoded = json_encode($data['value']);
            return is_string($encoded) && is_string($data['checksum'] ?? null)
                && hash_equals($data['checksum'], hash('sha256', $encoded)) ? $data['value'] : null;
        };
        if (($hit = $read()) !== null) {
            if ($profiling) {
                $this->recordArtifact($kind, 'hit', 1);
                $this->recordArtifact($kind, 'lookup_ms', (hrtime(true)-$startedAt)/1e6);
            }
            return $hit;
        }
        if ($profiling) $this->recordArtifact($kind, 'lookup_ms', (hrtime(true)-$startedAt)/1e6);
        if ($this->readOnly) return $this->buildArtifact($kind, $build, 'miss');
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            return $this->buildArtifact($kind, $build, 'miss');
        }
        $lock = @fopen($path.'.lock', 'c');
        $locked = false;
        $deadline = hrtime(true) + 50000000;
        if (is_resource($lock)) {
            do {
                $locked = @flock($lock, LOCK_EX|LOCK_NB);
                if (!$locked) usleep(1000);
            } while (!$locked && hrtime(true) < $deadline);
        }
        if (!$locked && $profiling) $this->recordArtifact($kind, 'timeout', 1);
        try {
            if ($locked && ($hit = $read()) !== null) {
                $this->recordArtifact($kind, 'hit', 1);
                return $hit;
            }
            $value = $this->buildArtifact($kind, $build, 'miss');
            if (!$locked) return $value;
            $writeStarted = $profiling ? hrtime(true) : 0;
            $temporary = null;
            try {
                $encodedValue = json_encode($value, JSON_THROW_ON_ERROR);
                $json = json_encode(['schema'=>2, 'value'=>$value, 'checksum'=>hash('sha256', $encodedValue)], JSON_THROW_ON_ERROR);
                if ($this->dynamicCache) $this->cleanup($directory, strlen($json));
                $temporary = @tempnam($directory, '.article-');
                if (!is_string($temporary) || @file_put_contents($temporary, $json) !== strlen($json)
                    || !@rename($temporary, $path)) {
                    $this->recordArtifact($kind, 'write_failure', 1);
                }
            } catch (\Throwable) {
                $this->recordArtifact($kind, 'write_failure', 1);
            } finally {
                if ($profiling) $this->recordArtifact($kind, 'write_ms', (hrtime(true)-$writeStarted)/1e6);
                if (is_string($temporary) && is_file($temporary)) @unlink($temporary);
            }

            return $value;
        } finally {
            if ($locked && is_resource($lock)) @flock($lock, LOCK_UN);
            if (is_resource($lock)) @fclose($lock);
        }
    }
    private function buildArtifact(string $kind, callable $build, string $outcome): array
    {
        $profiling = $this->profiling();
        $startedAt = $profiling ? hrtime(true) : 0;
        try {
            $value = $build();
            if ($profiling) $this->recordArtifact($kind, $outcome, 1);
            return $value;
        } finally {
            if ($profiling) $this->recordArtifact($kind, 'render_ms', (hrtime(true)-$startedAt)/1e6);
        }
    }
    private function recordArtifact(string $kind, string $metric, int|float $value): void
    {
        if (!$this->profiling()) return;
        $label = substr(preg_replace('/[^a-zA-Z0-9_.-]/', '_', $this->site.'.'.$this->collection) ?? 'unknown', 0, 96);
        $GLOBALS['webkernel_document_metrics'][$label][$kind.'_'.$metric] = ($GLOBALS['webkernel_document_metrics'][$label][$kind.'_'.$metric] ?? 0) + $value;
    }
    private function profiling(): bool { return (getenv('WEBKERNEL_PROFILE_REQUEST') ?: '') === '1'; }
    private function cleanup(string $directory, int $incoming): void
    {
        $files=glob($directory.'/*.json')?:[]; $total=$incoming; $oldest=[];
        foreach ($files as $file) { $total+=(int)@filesize($file); $oldest[$file]=(int)@filemtime($file); }
        asort($oldest);
        foreach ($oldest as $file=>$mtime) {
            if ($mtime+$this->maxAge<time() || $total>$this->storageBudget) {
                $lock=@fopen($file.'.lock','c');
                if ($lock===false) continue;
                if (!@flock($lock,LOCK_EX|LOCK_NB)) { @fclose($lock); continue; }
                $size=(int)@filesize($file);
                if (@unlink($file)) $total-=$size;
                @flock($lock,LOCK_UN);
                @fclose($lock);
            }
        }
    }
    public function renderArticle(string $documentId, string $pageLocale): ?RenderedArticle
    {
        $source=$this->sources($pageLocale)[$documentId]??null;
        if (!$source) return null;
        $data=$this->artifact('article',[$documentId,$pageLocale,$source],function () use ($source,$documentId): array {
            $this->metrics['article_builds']++;
            $text=(string)file_get_contents($source['path']);
            if ($this->documents[$documentId]['company_tokens']??false) $text=strtr($text,$this->tokens);
            [$markdown,$sections]=SectionBuilder::build($text);
            return ['html'=>Markdown::render($markdown,true),'sections'=>$sections,'sourceLocale'=>$source['locale'],'direction'=>in_array($source['locale'],['ar','he','fa','ur'],true)?'rtl':'ltr'];
        });
        if (!is_string($data['html']??null)||!is_array($data['sections']??null)||!is_string($data['sourceLocale']??null)||!in_array($data['direction']??null,['ltr','rtl'],true)) return null;
        return new RenderedArticle($data['html'],$data['sections'],$data['sourceLocale'],$data['direction']);
    }
    public function searchIndex(string $pageLocale, string $prefix = ''): array
    {
        return $this->artifact('index',[$pageLocale,$prefix,$this->sources($pageLocale)],function () use ($pageLocale,$prefix): array {
            $this->metrics['index_builds']++; $entries=[];
            foreach ($this->documents as $id=>$document) {
                $article=$this->renderArticle($id,$pageLocale); if (!$article) continue;
                $href=rtrim($prefix,'/').'/'.ltrim($id,'/');
                $parts=preg_split('/<h2 class="markdown-heading" id="([^"]+)">.*?<\/h2>/s',$article->html,-1,PREG_SPLIT_DELIM_CAPTURE);
                $label=$document['label']??$id;
                foreach ($parts as $n=>$part) {
                    if ($n%2===1) continue;
                    $text=trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($part),ENT_QUOTES|ENT_HTML5,'UTF-8'))??'');
                    if ($text==='') continue;
                    $section=$n>0 ? $article->sections[intdiv($n,2)-1] : null;
                    $entries[]=['id'=>$href.($section?'#'.$section['id']:''),'title'=>$section['label']??$label,'titles'=>[$label],'text'=>$text];
                }
            }
            return $entries;
        });
    }
}
