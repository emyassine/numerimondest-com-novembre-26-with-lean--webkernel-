<?php declare(strict_types=1);

namespace App\Studio\Presentation;

final class ImagenPreloads
{
    /** @var array<string, true> */
    private static array $sources = [];

    public static function register(string $source): void
    {
        if ($source !== '') {
            self::$sources[$source] = true;
        }
    }

    /** @return list<string> */
    public static function consume(): array
    {
        $sources = array_keys(self::$sources);
        self::$sources = [];

        return $sources;
    }
}
