<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Site;

interface PageProvider
{
    /** @return list<array{path: string, view: string, props?: array<string, mixed>, file?: string}> */
    public static function pages(array $site): array;

    /** @return array<string, mixed>|null Page-specific view props, or null when the page no longer exists. */
    public static function resolve(array $site, string $path): ?array;
}
