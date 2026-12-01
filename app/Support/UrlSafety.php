<?php

namespace App\Support;

class UrlSafety
{
    public static function isHttpUrl(?string $url): bool
    {
        if ($url === null) {
            return false;
        }

        $parts = parse_url(trim($url));

        return is_array($parts)
            && isset($parts['scheme'], $parts['host'])
            && in_array(strtolower($parts['scheme']), ['http', 'https'], true);
    }
}
