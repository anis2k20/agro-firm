@php
    $rowDisabled = $disabled ?? false;
@endphp
<div class="payment-row" data-stocking-row>
    <div class="field">
        <label>
            {{ __('admin.sales.fields.payment_method') }}
            <span class="muted">#{{ is_int($index) ? $index + 1 : $index }}</span>
        </label>
        <select
            name="payments[{{ $index }}][method]"
            class="input"
            data-payment-method
            required
            @disabled($rowDisabled)
        >
            @foreach ($paymentMethodOptions as $value => $label)
                <option value="{{ $value }}" @selected(old("payments.{$index}.method", $row['method'] ?? 'cash') === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @include('partials.errors', ['name' => "payments.{$index}.method"])
    </div>

    <div class="field">
        <label>{{ __('admin.sales.fields.payment_amount') }}</label>
        <input
            type="number"
            name="payments[{{ $index }}][amount]"
            value="{{ old("payments.{$index}.amount", $row['amount'] ?? '') }}"
            class="input"
            min="0.01"
            step="0.01"
            inputmode="decimal"
            required
            @disabled($rowDisabled)
        >
        @include('partials.errors', ['name' => "payments.{$index}.amount"])
    </div>

    <div class="field">
        <label>{{ __('admin.sales.fields.paid_on') }}</label>
        <input
            type="date"
            name="payments[{{ $index }}][paid_on]"
            value="{{ old("payments.{$index}.paid_on", $row['paid_on'] ?? $today) }}"
            class="input"
            max="{{ $today }}"
            @disabled($rowDisabled)
        >
        @include('partials.errors', ['name' => "payments.{$index}.paid_on"])
    </div>

    <div class="field">
        <label>{{ __('admin.sales.fields.reference') }}</label>
        <input
            type="text"
            name="payments[{{ $index }}][reference]"
            value="{{ old("payments.{$index}.reference", $row['reference'] ?? '') }}"
            class="input"
            maxlength="60"
            @disabled($rowDisabled)
        >
        @include('partials.errors', ['name' => "payments.{$index}.reference"])
    </div>

    <div class="field" data-voucher-code-field>
        <label>{{ __('admin.sales.fields.voucher_code') }}</label>
        <input
            type="text"
            name="payments[{{ $index }}][voucher_code]"
            value="{{ old("payments.{$index}.voucher_code", $row['voucher_code'] ?? '') }}"
            class="input"
            maxlength="12"
            autocomplete="off"
            placeholder="{{ __('admin.sales.fields.voucher_code') }}"
            @disabled($rowDisabled)
        >
        <p class="field-hint">{{ __('admin.sales.voucher_code_hint') }}</p>
        @include('partials.errors', ['name' => "payments.{$index}.voucher_code"])
    </div>

    <div class="stocking-row-actions">
        <button type="button" class="btn btn-secondary btn-sm" data-remove-stocking-row @disabled($rowDisabled)>
            {{ __('admin.common.delete') }}
        </button>
    </div>
</div>
