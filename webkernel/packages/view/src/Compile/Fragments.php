<?php declare(strict_types=1);
namespace Webkernel\View\Compile;

final class Fragments
{
    public static function compile(string $source, State $state): string
    {
        $active=null; $names=[]; $offset=0; $out=''; $depth=0;
        preg_match_all('/<\/?x-[^>]+>|@fragment\s*\(|@endfragment\b/', $source,$tokens,PREG_OFFSET_CAPTURE);
        foreach ($tokens[0] as [$token,$position]) {
            if ($position<$offset) continue;
            if (str_starts_with($token,'<')) { if (str_starts_with($token,'</')) --$depth; elseif (!str_ends_with($token,'/>')) ++$depth; continue; }
            $line=substr_count(substr($source,0,$position),"\n")+1;
            $fail=static function(string $message) use($state,$line): never { throw new \InvalidArgumentException(($state->source_path??'inline').':'.$line.': '.$message); };
            $out.=substr($source,$offset,$position-$offset);
            if ($token==='@endfragment') {
                if ($active===null) $fail('Unmatched @endfragment.');
                if ($depth!==$active['depth']) $fail('Fragment crosses a component boundary.');
                $body=substr($source,$active['start'],$position-$active['start']);
                if (preg_match('/@(once|push\w*|section\w*|extends|prepend|yield\w*|include\w*|csrf|method|preload|asset)\b|<\s*script\b|<\s*style\b|\bnonce\s*=|\$csp_nonce\b/i', $body)) {
                    $fail('Fragment contains request-specific markup or rendering side effects.');
                }
                foreach (token_get_all($body) as $phpToken) {
                    if (is_array($phpToken) && in_array($phpToken[0], [T_RETURN, T_BREAK, T_CONTINUE, T_GOTO, T_EXIT, T_YIELD, T_YIELD_FROM, T_HALT_COMPILER], true)) $fail('Fragment contains escaping PHP control flow.');
                }
                $id=$active['id'];
                $out.="<?php \$__fh$id = ob_get_clean(); \$__webkernel_fragments->endRender(\$__fk$id); \$__webkernel_fragments->publish(\$__fk$id, \$__fh$id); } catch (\\Throwable \$__fe$id) { while (ob_get_level() > \$__fl$id) ob_end_clean(); throw \$__fe$id; } finally { \$__webkernel_fragments->abort(\$__fk$id); } ?>";
                $out.="<?php endif; echo \$__fh$id; ?>";
                $active=null; $offset=$position+strlen($token); continue;
            }
            if ($active!==null) $fail('Nested fragments are forbidden.');
            $start=$position+strlen($token); $cursor=$start; $balance=1; $quote=null;
            for (;$cursor<strlen($source);++$cursor) { $char=$source[$cursor]; if ($quote!==null) { if ($char==='\\') {++$cursor;continue;} if ($char===$quote) $quote=null; continue; } if ($char==='"'||$char==="'") {$quote=$char;continue;} if ($char==='(') ++$balance; if ($char===')' && --$balance===0) break; }
            if ($balance!==0) $fail('Unclosed fragment expression.');
            $args=substr($source,$start,$cursor-$start);
            if (!preg_match('/\A\s*([\'\"])([a-z][a-z0-9-]*\.[a-z][a-z0-9_.-]{0,90})\1\s*\z/',$args,$match)) $fail('Use a plain owner-qualified fragment name of at most 96 bytes.');
            if (strlen($match[2]) > 96) $fail('Fragment name may not exceed 96 bytes.');
            if (isset($names[$match[2]])) $fail('Duplicate fragment name.');
            $names[$match[2]]=true; $id=count($names);
            $active=['id'=>$id,'depth'=>$depth,'start'=>$cursor+1];
            $out.="<?php \$__fk$id = \$__webkernel_fragments->key($args); if ((\$__fh$id = \$__webkernel_fragments->lookup(\$__fk$id)) === null): \$__webkernel_fragments->beginRender(\$__fk$id); \$__fl$id = ob_get_level(); ob_start(); try { ?>";
            $offset=$cursor+1;
        }
        if ($active!==null) throw new \InvalidArgumentException(($state->source_path??'inline').': Unclosed @fragment.');
        return $out.substr($source,$offset);
    }
}
