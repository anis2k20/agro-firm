@php
    $rowDisabled = $disabled ?? false;
    $selectedProductId = (int) ($row['product_id'] ?? 0);
    $selectedProduct = null;
    foreach ($productData as $product) {
        if ((int) $product['id'] === $selectedProductId) {
            $selectedProduct = $product;
            break;
        }
    }
    $isDirect = ($selectedProduct['stock_mode'] ?? '') === 'direct';
    $selectedUnit = (string) ($row['entered_unit'] ?? '');
@endphp
<div class="sale-row" data-stocking-row data-sale-row>
    <div class="field">
        <label>
            {{ __('admin.sales.fields.product') }}
            <span class="muted">#{{ is_int($index) ? $index + 1 : $index }}</span>
        </label>
        <select
            name="items[{{ $index }}][product_id]"
            class="input"
            required
            data-sale-product
            @disabled($rowDisabled)
        >
            <option value="">{{ __('admin.common.none') }}</option>
            @foreach ($productData as $product)
                <option value="{{ $product['id'] }}" @selected($selectedProductId === (int) $product['id'])>
                    {{ $product['name'] }} — {{ $product['base_unit_label'] }}
                </option>
            @endforeach
        </select>
        @include('partials.errors', ['name' => "items.{$index}.product_id"])
    </div>

    <div class="field">
        <label>{{ __('admin.sales.fields.entered_unit') }}</label>
        <select
            name="items[{{ $index }}][entered_unit]"
            class="input"
            required
            data-sale-unit
            @disabled($rowDisabled)
        >
            <option value="">{{ __('admin.sales.select_unit') }}</option>
            @if ($selectedProduct)
                @foreach ($selectedProduct['units'] as $unit)
                    <option value="{{ $unit['unit'] }}" @selected($selectedUnit === $unit['unit'])>
                        {{ $unit['unit'] }}
                        @if (bccomp($unit['factor'], '1', 6) !== 0)
                            (×{{ $unit['factor'] }})
                        @endif
                    </option>
                @endforeach
            @endif
        </select>
        @include('partials.errors', ['name' => "items.{$index}.entered_unit"])
    </div>

    <div class="field">
        <label>{{ __('admin.sales.fields.entered_qty') }}</label>
        <input
            type="number"
            name="items[{{ $index }}][entered_qty]"
            value="{{ old("items.{$index}.entered_qty", $row['entered_qty'] ?? '') }}"
            class="input"
            min="0.001"
            step="0.001"
            inputmode="decimal"
            required
            @disabled($rowDisabled)
        >
        @include('partials.errors', ['name' => "items.{$index}.entered_qty"])
    </div>

    <div class="field">
        <label>{{ __('admin.sales.fields.unit_price') }}</label>
        <input
            type="number"
            name="items[{{ $index }}][unit_price]"
            value="{{ old("items.{$index}.unit_price", $row['unit_price'] ?? '') }}"
            class="input"
            min="0"
            step="0.01"
            inputmode="decimal"
            required
            data-sale-unit-price
            @disabled($rowDisabled)
        >
        @include('partials.errors', ['name' => "items.{$index}.unit_price"])
    </div>

    <div class="field">
        <label>{{ __('admin.sales.fields.line_discount') }}</label>
        <div class="sale-discount-pair">
            <select
                name="items[{{ $index }}][line_discount_type]"
                class="input"
                @disabled($rowDisabled)
            >
                @foreach (\App\Enums\DiscountType::options() as $value => $label)
                    <option value="{{ $value }}" @selected(old("items.{$index}.line_discount_type", $row['line_discount_type'] ?? 'none') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <input
                type="number"
                name="items[{{ $index }}][line_discount_value]"
                value="{{ old("items.{$index}.line_discount_value", $row['line_discount_value'] ?? '0.00') }}"
                class="input"
                min="0"
                step="0.01"
                inputmode="decimal"
                aria-label="{{ __('admin.sales.fields.line_discount_value') }}"
                @disabled($rowDisabled)
            >
        </div>
        @include('partials.errors', ['name' => "items.{$index}.line_discount_value"])
    </div>

    <div class="sale-direct" data-sale-direct @if (! $isDirect) hidden @endif>
        <div class="field">
            <label>{{ __('admin.sales.fields.livestock_unit') }}</label>
            <select
                name="items[{{ $index }}][livestock_unit_id]"
                class="input"
                @disabled(! $isDirect || $rowDisabled)
            >
                <option value="">{{ __('admin.common.none') }}</option>
                @foreach ($unitOptions as $value => $label)
                    <option value="{{ $value }}" @selected((string) old("items.{$index}.livestock_unit_id", $row['livestock_unit_id'] ?? '') === (string) $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @include('partials.errors', ['name' => "items.{$index}.livestock_unit_id"])
        </div>

        <div class="field">
            <label>{{ __('admin.sales.fields.weight_kg') }}</label>
            <input
                type="number"
                name="items[{{ $index }}][weight_kg]"
                value="{{ old("items.{$index}.weight_kg", $row['weight_kg'] ?? '') }}"
                class="input"
                min="0.001"
                step="0.001"
                inputmode="decimal"
                @disabled(! $isDirect || $rowDisabled)
            >
            @include('partials.errors', ['name' => "items.{$index}.weight_kg"])
        </div>
    </div>

    <div class="stocking-row-actions">
        <button type="button" class="btn btn-secondary btn-sm" data-remove-stocking-row @disabled($rowDisabled)>
            {{ __('admin.common.delete') }}
        </button>
    </div>
</div>
