<?php declare(strict_types=1);

if (! function_exists('request_time')) {
    /** Return the elapsed request time in milliseconds. */
    function request_time(): float
    {
        $started_at = $GLOBALS['webkernel_request_started_at'] ?? null;
        if (! is_int($started_at)) {
            throw new RuntimeException('The request start time is unavailable.');
        }

        return (hrtime(true) - $started_at) / 1_000_000;
    }
}
