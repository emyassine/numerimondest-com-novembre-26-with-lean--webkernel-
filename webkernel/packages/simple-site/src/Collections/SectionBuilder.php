<?php declare(strict_types=1);
namespace Webkernel\SimpleSite\Collections;
/** One heading identity source for rendered articles, both TOCs and search. */
final class SectionBuilder
{
    public static function build(string $source): array
    {
        $sections = []; $used = []; $fence = null; $lines = preg_split('/\R/', $source) ?: [];
        foreach ($lines as &$line) {
            if (preg_match('/^\s*(`{3,}|~{3,})/', $line, $match)) {
                if ($fence === null) $fence = $match[1][0];
                elseif ($fence === $match[1][0]) $fence = null;
                continue;
            }
            if ($fence !== null || !preg_match('/^##\s+(.+?)\s*#*$/', $line, $match)) continue;
            $label = self::plainHeading($match[1]);
            $ascii = function_exists('iconv') ? iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$label) : false;
            $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',is_string($ascii) ? $ascii : $label) ?? '', '-'));
            $base = $base ?: 'section-'.(count($sections)+1); $id = $base;
            for ($n = 2; isset($used[$id]); $n++) $id = $base.'-'.$n;
            $used[$id] = true;
            $sections[] = ['id'=>$id,'label'=>$label];
            $line = '<h2 class="markdown-heading" id="'.$id.'">'.htmlspecialchars($label,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</h2>';
        }
        unset($line);
        return [implode("\n", $lines), $sections];
    }

    private static function plainHeading(string $heading): string
    {
        $heading = preg_replace('/!\[([^\]]*)\]\([^)]*\)/', '$1', $heading) ?? $heading;
        $heading = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', $heading) ?? $heading;
        $heading = preg_replace('/<[^>]*>/', '', $heading) ?? $heading;
        $heading = str_replace(['**', '__', '`', '*', '_', '~~'], '', $heading);

        return trim(html_entity_decode($heading, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
