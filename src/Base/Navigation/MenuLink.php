<?php

declare(strict_types=1);

namespace Base\Navigation;

use DOMDocument;

final class MenuLink
{
    /** Preserve presentation metadata from legacy menu records. */
    public static function presentationAttributes(?string $fragment): array
    {
        if ($fragment === null || trim($fragment) === '' || str_contains($fragment, "\0")) {
            return [];
        }

        $document = new DOMDocument();
        $document->loadHTML('<meta charset="utf-8"><a ' . $fragment . '></a>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $link = $document->getElementsByTagName('a')->item(0);
        $attributes = [];
        foreach (['title', 'aria-label', 'aria-description'] as $name) {
            if ($link?->hasAttribute($name)) {
                $attributes[$name] = $link->getAttribute($name);
            }
        }

        return $attributes;
    }

    /** Local paths, fragments, queries and absolute HTTP(S) links in the public menu. */
    public static function href(?string $url): string
    {
        if ($url === null || $url === '' || preg_match('~[\x00-\x20\x7f\\\\]~', $url)
            || str_starts_with($url, '//')) {
            return '#';
        }

        $parts = parse_url($url);
        if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
            return '#';
        }
        if (isset($parts['scheme']) && (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || empty($parts['host']))) {
            return '#';
        }

        return $url;
    }
}
