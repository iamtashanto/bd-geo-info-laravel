<?php

declare(strict_types=1);

namespace TAShanto\BdGeoInfo\Support;

use RuntimeException;

/** @internal */
final class Dataset
{
    private array $files = [];

    public function read(string $name): array
    {
        return $this->files[$name] ??= $this->decode($name);
    }

    private function decode(string $name): array
    {
        $path = __DIR__ . "/../../resources/data/{$name}.json";
        $contents = is_readable($path) ? file_get_contents($path) : false;

        if ($contents === false) {
            throw new RuntimeException("Could not read the Bangladesh geography dataset: {$name}");
        }

        return json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
    }
}
