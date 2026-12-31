<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Which addresses are switched off (config/legacy.php). */
final class LegacySections
{
    public static function enabled(): bool
    {
        return (bool) config('legacy.enabled');
    }

    /** Path patterns that answer 404 right now. @return list<string> */
    public static function hidden(): array
    {
        return self::enabled() ? [] : config('legacy.paths');
    }

    /** Takes a path ("/forum") or a full address of this site; other sites are never hidden. */
    public static function hides(string $url): bool
    {
        if (preg_match('#^https?://#i', $url) && ! str_starts_with($url, rtrim(url('/'), '/'))) {
            return false;
        }
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        return $path !== '' && Str::is(self::hidden(), $path);
    }
}
