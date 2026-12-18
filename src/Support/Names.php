<?php

declare(strict_types=1);

namespace TAShanto\BdGeoInfo\Support;

use Normalizer;

/** @internal */
final class Names
{
    private const ALIASES = [
        'barishal' => 'barisal',
        'bhully' => 'bhulli',
        'ভুল্লী' => 'ভূল্লী',
        'chittagong' => 'chattagram',
        'chattogram' => 'chattagram',
        'comilla' => 'cumilla',
        'jessore' => 'jashore',
    ];

    public static function fold(string $name): string
    {
        $normalized = Normalizer::normalize($name, Normalizer::FORM_KC);

        if ($normalized === false) {
            return '';
        }

        return preg_replace('/[^a-z0-9_\x{0980}-\x{09FF}]+/u', '', mb_strtolower($normalized, 'UTF-8')) ?? '';
    }

    public static function normalize(string $name): string
    {
        return str_replace('য', 'য়', self::fold($name));
    }

    public static function alias(string $name): string
    {
        $normalized = self::normalize($name);

        return self::ALIASES[$normalized] ?? $normalized;
    }
}
