@php
    $showDates = $showDates ?? true;
    $reportType = \Illuminate\Support\Str::afterLast((string) request()->route()?->getName(), '.');
    $exportTypes = ['units', 'sectors', 'farm', 'usage', 'fcr', 'mortality', 'dues', 'sales', 'stock'];
    $exportQuery = array_filter([
        'date_from' => $filters->dateFrom,
        'date_to' => $filters->dateTo,
        'sector' => $filters->sector?->value,
        'unit_id' => $filters->unitId,
        'product_id' => $filters->productId,
        'item_type' => $filters->itemType?->value,
    ], static fn ($value): bool => $value !== null && $value !== '');
@endphp

<form method="GET" action="{{ $action }}" class="filter-bar filter-bar-grid" role="search">
    @if ($showDates)
    <x-admin.date-picker
        id="report-date-from"
        name="date_from"
        :label="__('admin.reports.filters.date_from')"
        :value="$filters->dateFrom"
    />
    <x-admin.date-picker
        id="report-date-to"
        name="date_to"
        :label="__('admin.reports.filters.date_to')"
        :value="$filters->dateTo"
    />
    @endif
    @if ($showSector ?? false)
    <x-admin.select
        id="report-sector"
        name="sector"
        :label="__('admin.reports.filters.sector')"
        :options="$sectorOptions"
        :value="$filters->sector?->value"
    />
    @endif
    @if ($showUnit ?? false)
    <x-admin.select
        id="report-unit"
        name="unit_id"
        :label="__('admin.reports.filters.unit')"
        :options="$unitOptions"
        :value="$filters->unitId"
    />
    @endif
    @if ($showProduct ?? false)
    <x-admin.select
        id="report-product"
        name="product_id"
        :label="__('admin.reports.filters.product')"
        :options="$productOptions"
        :value="$filters->productId"
    />
    @endif
    @if ($showItemType ?? false)
    <x-admin.select
        id="report-item-type"
        name="item_type"
        :label="__('admin.reports.filters.item_type')"
        :options="$itemTypeOptions"
        :value="$filters->itemType?->value"
    />
    @endif
    <div class="filter-actions">
        <button type="submit" class="btn btn-secondary">{{ __('admin.common.filter') }}</button>
        <a href="{{ $action }}" class="btn btn-secondary">{{ __('admin.common.reset') }}</a>
        @if (in_array($reportType, $exportTypes, true))
            <a href="{{ route('reports.export', array_merge(['type' => $reportType], $exportQuery)) }}" class="btn btn-primary">
                {{ __('admin.reports.export') }}
            </a>
        @endif
    </div>
</form>
