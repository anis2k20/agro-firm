@php
    $rowDisabled = $disabled ?? false;
@endphp
<div class="purchase-row" data-stocking-row>
    <div class="field">
        <label>
            {{ __('admin.purchases.fields.item') }}
            <span class="muted">#{{ is_int($index) ? $index + 1 : $index }}</span>
        </label>
        <select
            name="items[{{ $index }}][item_id]"
            class="input"
            required
            @disabled($rowDisabled)
        >
            <option value="">{{ __('admin.common.none') }}</option>
            @foreach ($itemOptions as $value => $label)
                <option value="{{ $value }}" @selected((string) old("items.{$index}.item_id", $row['item_id'] ?? '') === (string) $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @include('partials.errors', ['name' => "items.{$index}.item_id"])
    </div>

    <div class="field">
        <label>{{ __('admin.purchases.fields.quantity') }}</label>
        <input
            type="number"
            name="items[{{ $index }}][quantity]"
            value="{{ old("items.{$index}.quantity", $row['quantity'] ?? '') }}"
            class="input"
            min="0.001"
            step="0.001"
            inputmode="decimal"
            required
            @disabled($rowDisabled)
        >
        @include('partials.errors', ['name' => "items.{$index}.quantity"])
    </div>

    <div class="field">
        <label>{{ __('admin.purchases.fields.unit_price') }}</label>
        <input
            type="number"
            name="items[{{ $index }}][unit_price]"
            value="{{ old("items.{$index}.unit_price", $row['unit_price'] ?? '') }}"
            class="input"
            min="0"
            step="0.0001"
            inputmode="decimal"
            required
            @disabled($rowDisabled)
        >
        @include('partials.errors', ['name' => "items.{$index}.unit_price"])
    </div>

    <div class="stocking-row-actions">
        <button type="button" class="btn btn-secondary btn-sm" data-remove-stocking-row>
            {{ __('admin.common.delete') }}
        </button>
    </div>
</div>
