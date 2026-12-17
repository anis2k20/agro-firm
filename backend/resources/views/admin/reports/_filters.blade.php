@php
    $showDates = $showDates ?? true;
@endphp

<form method="GET" action="{{ $action }}" class="filter-bar filter-bar-grid" role="search">
    @if ($showDates)
        <div class="field">
            <label for="report-date-from">{{ __('admin.reports.filters.date_from') }}</label>
            <input
                id="report-date-from"
                type="date"
                name="date_from"
                value="{{ $filters->dateFrom }}"
                class="input"
            >
        </div>
        <div class="field">
            <label for="report-date-to">{{ __('admin.reports.filters.date_to') }}</label>
            <input
                id="report-date-to"
                type="date"
                name="date_to"
                value="{{ $filters->dateTo }}"
                class="input"
            >
        </div>
    @endif
    @if ($showSector ?? false)
        <div class="field">
            <label for="report-sector">{{ __('admin.reports.filters.sector') }}</label>
            <select id="report-sector" name="sector" class="input">
                <option value="">{{ __('admin.common.none') }}</option>
                @foreach ($sectorOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters->sector?->value === (string) $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif
    @if ($showUnit ?? false)
        <div class="field">
            <label for="report-unit">{{ __('admin.reports.filters.unit') }}</label>
            <select id="report-unit" name="unit_id" class="input">
                <option value="">{{ __('admin.common.none') }}</option>
                @foreach ($unitOptions as $value => $label)
                    <option value="{{ $value }}" @selected((string) $filters->unitId === (string) $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif
    @if ($showProduct ?? false)
        <div class="field">
            <label for="report-product">{{ __('admin.reports.filters.product') }}</label>
            <select id="report-product" name="product_id" class="input">
                <option value="">{{ __('admin.common.none') }}</option>
                @foreach ($productOptions as $value => $label)
                    <option value="{{ $value }}" @selected((string) $filters->productId === (string) $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif
    @if ($showItemType ?? false)
        <div class="field">
            <label for="report-item-type">{{ __('admin.reports.filters.item_type') }}</label>
            <select id="report-item-type" name="item_type" class="input">
                <option value="">{{ __('admin.common.none') }}</option>
                @foreach ($itemTypeOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters->itemType?->value === (string) $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif
    <div class="filter-actions">
        <button type="submit" class="btn btn-secondary">{{ __('admin.common.filter') }}</button>
        <a href="{{ $action }}" class="btn btn-secondary">{{ __('admin.common.reset') }}</a>
    </div>
</form>
