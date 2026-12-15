<?php

namespace App\Http\Requests\Concerns;

trait ParsesUnitOptions
{
    /**
     * Convert "unit,factor" lines from the form into the JSON structure stored on products.
     *
     * @return array<int, array{unit: string, factor: string}>|null
     */
    protected function parseUnitOptions(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $options = [];

        foreach (preg_split('/\r\n|\r|\n/', $value) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $parts = array_map('trim', explode(',', $line));

            if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
                // Keep an invalid row so validation reports the problem instead of dropping it silently.
                $options[] = ['unit' => mb_substr($line, 0, 20), 'factor' => 'invalid'];

                continue;
            }

            $options[] = ['unit' => $parts[0], 'factor' => $parts[1]];
        }

        return $options === [] ? null : $options;
    }
}
