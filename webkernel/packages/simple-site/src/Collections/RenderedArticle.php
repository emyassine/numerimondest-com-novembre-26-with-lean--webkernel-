<?php declare(strict_types=1);
namespace Webkernel\SimpleSite\Collections;
final readonly class RenderedArticle
{
    public function __construct(public string $html, public array $sections, public string $sourceLocale, public string $direction) {}
}
