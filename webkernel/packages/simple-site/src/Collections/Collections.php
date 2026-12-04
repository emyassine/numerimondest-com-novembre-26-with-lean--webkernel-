<?php declare(strict_types=1);
namespace Webkernel\SimpleSite\Collections;
use Webkernel\Config\Config;
use Webkernel\ServiceProvider\Deployment\DeploymentLock;
final class Collections
{
    public static function get(string $id, ?string $artifactDirectory = null): DocumentCollection
    {
        $settings=Config::get('document-collections.'.$id);
        if (!is_array($settings)) throw new \InvalidArgumentException('Unknown document collection: '.$id);
        $tokens=[];
        foreach ($settings['tokens']??[] as $token=>$configKey) $tokens[$token]=(string)Config::get($configKey,'');
        $release=DeploymentLock::read(base_path());
        $siteSettings=Config::get('simple-site.sites.'.$settings['site'],[]);
        $enabled=$artifactDirectory!==null || (is_array($siteSettings)
            && (($siteSettings['fragment_cache']['enabled']??false)===true)
            && getenv('WEBKERNEL_DISABLE_FRAGMENTS')!=='1');
        $directory=$artifactDirectory ?? DeploymentLock::artifactDirectory(base_path(),'documents');
        $manifestPath=$directory !== null ? $directory.'/'.hash('sha256',$id).'.manifest.json' : null;
        $raw=$manifestPath!==null ? @file_get_contents($manifestPath) : false;
        $manifest=is_string($raw) ? json_decode($raw,true) : null;
        return new DocumentCollection($settings['root'],$directory ?? base_path('runtime/cache/documents'),Config::get($settings['documents_config'],[]),$settings['locales'],$settings['fallback'],$tokens,$settings['site'].'.'.$id, $artifactDirectory!==null ? null : ($release['generation']??null), is_array($manifest)?$manifest:null, $enabled, $artifactDirectory===null, (int)($settings['storage_budget_bytes']??67108864), (int)($settings['max_ttl_seconds']??604800));
    }
}
