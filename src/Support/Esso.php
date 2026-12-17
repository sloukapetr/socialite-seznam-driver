<?php

namespace Sloukapetr\SocialiteSeznamDriver\Support;

use InvalidArgumentException;

class Esso
{
    /**
     * Cleaned SVG markup keyed by tone (`red`, `white`, `black`).
     *
     * @var array<string, string>
     */
    private static array $cache = [];

    public static function inline(string $tone, int $size): string
    {
        $svg = self::contents($tone);

        $open = sprintf(
            '<svg width="%d" height="%d" aria-hidden="true" focusable="false"',
            $size,
            $size,
        );

        $inlined = preg_replace('/<svg\b/', $open, $svg, 1);

        return is_string($inlined) ? $inlined : $svg;
    }

    private static function contents(string $tone): string
    {
        if (! isset(self::$cache[$tone])) {
            $path = dirname(__DIR__, 2).'/resources/svg/seznam-esko-'.$tone.'.svg';

            if (! is_file($path)) {
                throw new InvalidArgumentException("Unknown Seznam esso [{$tone}].");
            }

            $svg = file_get_contents($path);

            if ($svg === false) {
                throw new InvalidArgumentException("Unable to read Seznam esso [{$tone}].");
            }

            $svg = preg_replace('/\sxmlns:c2pa="[^"]*"/', '', $svg) ?? $svg;
            $svg = preg_replace('/<metadata\b[^>]*>.*?<\/metadata>/s', '', $svg) ?? $svg;

            self::$cache[$tone] = trim($svg);
        }

        return self::$cache[$tone];
    }
}
