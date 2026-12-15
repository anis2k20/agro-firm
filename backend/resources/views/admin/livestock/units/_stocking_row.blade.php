@php
    $rowDisabled = $disabled ?? false;
@endphp
<div class="stocking-row" data-stocking-row>
    <div class="field">
        <label>
            {{ __('admin.livestock.fields.stocking_species') }}
            <span class="muted">#{{ is_int($index) ? $index + 1 : $index }}</span>
        </label>
        <select
            name="stockings[{{ $index }}][species_id]"
            class="input"
            required
            @disabled($rowDisabled)
        >
            <option value="">{{ __('admin.common.none') }}</option>
            @foreach ($speciesOptions as $value => $label)
                <option value="{{ $value }}" @selected((string) old("stockings.{$index}.species_id", $row['species_id'] ?? '') === (string) $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label>{{ __('admin.livestock.fields.stocking_quantity') }}</label>
        <input
            type="number"
            name="stockings[{{ $index }}][quantity]"
            value="{{ old("stockings.{$index}.quantity", $row['quantity'] ?? '') }}"
            class="input"
            min="1"
            step="1"
            inputmode="numeric"
            required
            @disabled($rowDisabled)
        >
    </div>

    <div class="field">
        <label>{{ __('admin.livestock.fields.avg_weight_g') }}</label>
        <input
            type="number"
            name="stockings[{{ $index }}][avg_weight_g]"
            value="{{ old("stockings.{$index}.avg_weight_g", $row['avg_weight_g'] ?? '') }}"
            class="input"
            min="0"
            step="0.01"
            inputmode="decimal"
            @disabled($rowDisabled)
        >
    </div>

    <div class="field">
        <label>{{ __('admin.livestock.fields.stocked_on') }}</label>
        <input
            type="date"
            name="stockings[{{ $index }}][stocked_on]"
            value="{{ old("stockings.{$index}.stocked_on", $row['stocked_on'] ?? $today) }}"
            class="input"
            required
            @disabled($rowDisabled)
        >
    </div>

    <div class="stocking-row-actions">
        <button type="button" class="btn btn-secondary btn-sm" data-remove-stocking-row>
            {{ __('admin.common.delete') }}
        </button>
    </div>
</div>
