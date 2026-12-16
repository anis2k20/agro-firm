<?php

namespace App\Services\Accounting;

use App\Enums\BaseUnit;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

/**
 * R9 unit conversion: a sale line is entered in the product base unit or in one
 * of the configured unit options (piece, hali, dozen, ...) with its factor.
 */
final class ProductUnitConverter
{
    public function baseUnitValue(Product $product): string
    {
        return $product->base_unit instanceof BaseUnit
            ? $product->base_unit->value
            : (string) $product->base_unit;
    }

    /**
     * @return list<array{unit: string, factor: string}>
     */
    public function units(Product $product): array
    {
        $units = [[
            'unit' => $this->baseUnitValue($product),
            'factor' => '1',
        ]];

        foreach ((array) ($product->unit_options ?? []) as $option) {
            if (! is_array($option)) {
                continue;
            }

            $unit = isset($option['unit']) ? (string) $option['unit'] : '';
            $factor = isset($option['factor']) ? (string) $option['factor'] : '';

            if ($unit === '' || $factor === '' || bccomp($factor, '0', 6) <= 0) {
                continue;
            }

            $units[] = ['unit' => $unit, 'factor' => $factor];
        }

        return $units;
    }

    /**
     * @return string factor that converts an entered quantity into base units
     */
    public function factorFor(Product $product, string $enteredUnit, string $errorKey): string
    {
        foreach ($this->units($product) as $unit) {
            if ($unit['unit'] === $enteredUnit) {
                return $unit['factor'];
            }
        }

        $locale = app()->getLocale();

        throw ValidationException::withMessages([
            $errorKey => __('admin.sales.errors.unknown_unit', [
                'product' => $locale === 'bn' ? $product->name_bn : $product->name_en,
                'unit' => $enteredUnit,
            ]),
        ]);
    }
}
