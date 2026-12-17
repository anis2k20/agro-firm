<?php

namespace App\Services\Reports;

use App\Enums\ItemType;
use App\Enums\SpeciesCategory;
use Illuminate\Http\Request;

/**
 * Validated report filters. Read-only GET inputs are normalised here; invalid
 * values are ignored instead of being passed into queries.
 */
final class ReportFilters
{
    public function __construct(
        public readonly ?string $dateFrom = null,
        public readonly ?string $dateTo = null,
        public readonly ?SpeciesCategory $sector = null,
        public readonly ?int $unitId = null,
        public readonly ?int $productId = null,
        public readonly ?ItemType $itemType = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $dateFrom = self::parseDate($request->query('date_from'));
        $dateTo = self::parseDate($request->query('date_to'));

        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $sectorValue = $request->query('sector');
        $sector = is_string($sectorValue) ? SpeciesCategory::tryFrom($sectorValue) : null;

        $itemTypeValue = $request->query('item_type');
        $itemType = is_string($itemTypeValue) ? ItemType::tryFrom($itemTypeValue) : null;

        return new self(
            $dateFrom,
            $dateTo,
            $sector,
            self::positiveInt($request->query('unit_id')),
            self::positiveInt($request->query('product_id')),
            $itemType,
        );
    }

    public static function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            return null;
        }

        return $value;
    }

    private static function positiveInt(mixed $value): ?int
    {
        if (! is_scalar($value)) {
            return null;
        }

        $filtered = filter_var((string) $value, FILTER_VALIDATE_INT);

        if ($filtered === false || $filtered <= 0) {
            return null;
        }

        return $filtered;
    }
}
