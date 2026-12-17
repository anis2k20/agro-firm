@extends('layouts.app')

@section('title', __('admin.sales.create_title'))

@section('content')
    @php
        $rows = old('items');
        if (! is_array($rows) || $rows === []) {
            $rows = [[
                'product_id' => '',
                'entered_unit' => '',
                'entered_qty' => '',
                'unit_price' => '',
                'weight_kg' => '',
                'line_discount_type' => 'none',
                'line_discount_value' => '0.00',
                'livestock_unit_id' => '',
            ]];
        }

        $paymentRows = old('payments');
        if (! is_array($paymentRows) || $paymentRows === []) {
            $paymentRows = [[
                'method' => 'cash',
                'amount' => '',
                'paid_on' => $today,
                'reference' => '',
                'voucher_code' => '',
            ]];
        }
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.sales.create_title') }}</h1>
            <p class="muted">{{ __('admin.sales.create_hint') }}</p>
        </div>
        <a href="{{ route('sales.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <script type="application/json" id="sale-product-data">@json($productData)</script>

    <form method="POST" action="{{ route('sales.store') }}" class="form-stack" novalidate>
        @csrf

        <section class="card field-group">
            <h2>{{ __('admin.sales.sections.header') }}</h2>

            <div class="form-grid">
                <div class="field">
                    <label for="sale-customer">{{ __('admin.sales.fields.customer') }}</label>
                    <select id="sale-customer" name="customer_id" class="input">
                        <option value="">{{ __('admin.sales.walk_in') }}</option>
                        @foreach ($customerOptions as $value => $label)
                            <option value="{{ $value }}" @selected((string) old('customer_id') === (string) $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'customer_id'])
                </div>

                <div class="field">
                    <label for="sale-date">{{ __('admin.sales.fields.sold_on') }}</label>
                    <input
                        id="sale-date"
                        type="date"
                        name="sold_on"
                        value="{{ old('sold_on', $today) }}"
                        class="input"
                        max="{{ $today }}"
                        required
                    >
                    @include('partials.errors', ['name' => 'sold_on'])
                </div>

                <div class="field field-full">
                    <label for="sale-notes">{{ __('admin.sales.fields.notes') }}</label>
                    <textarea id="sale-notes" name="notes" class="input" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
                    @include('partials.errors', ['name' => 'notes'])
                </div>
            </div>
        </section>

        <section class="card field-group">
            <h2>{{ __('admin.sales.sections.items') }}</h2>
            <p class="field-hint">{{ __('admin.sales.items_hint') }}</p>
            @include('partials.errors', ['name' => 'items'])

            <div class="stockings-list" data-rows-container="sale-items">
                @foreach ($rows as $index => $row)
                    @include('admin.sales._item_row', [
                        'index' => $index,
                        'row' => is_array($row) ? $row : [],
                        'productData' => $productData,
                        'unitOptions' => $unitOptions,
                    ])
                @endforeach
            </div>

            <template id="sale-item-template">
                @include('admin.sales._item_row', [
                    'index' => '__INDEX__',
                    'row' => [],
                    'productData' => $productData,
                    'unitOptions' => $unitOptions,
                    'disabled' => true,
                ])
            </template>

            <div class="form-actions">
                <button
                    type="button"
                    class="btn btn-secondary"
                    data-add-row="sale-items"
                    data-template="sale-item-template"
                >
                    {{ __('admin.sales.fields.add_item') }}
                </button>
            </div>
        </section>

        <section class="card field-group">
            <h2>{{ __('admin.sales.sections.discount') }}</h2>

            <div class="form-grid">
                <div class="field">
                    <label for="sale-discount-type">{{ __('admin.sales.fields.discount_type') }}</label>
                    <select id="sale-discount-type" name="discount_type" class="input" data-sale-discount-type>
                        @foreach ($discountTypeOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('discount_type', 'none') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'discount_type'])
                </div>

                <div class="field">
                    <label for="sale-discount-value">{{ __('admin.sales.fields.discount_value') }}</label>
                    <input
                        id="sale-discount-value"
                        type="number"
                        name="discount_value"
                        value="{{ old('discount_value', '0.00') }}"
                        class="input"
                        min="0"
                        step="0.01"
                        inputmode="decimal"
                        data-sale-discount-value
                    >
                    @include('partials.errors', ['name' => 'discount_value'])
                </div>
            </div>
        </section>

        <section class="card field-group">
            <h2>{{ __('admin.sales.sections.payments') }}</h2>
            <p class="field-hint">{{ __('admin.sales.payments_hint') }}</p>
            @include('partials.errors', ['name' => 'payments'])

            <div class="stockings-list" data-rows-container="sale-payments">
                @foreach ($paymentRows as $index => $row)
                    @include('admin.sales._payment_row', [
                        'index' => $index,
                        'row' => is_array($row) ? $row : [],
                        'paymentMethodOptions' => $paymentMethodOptions,
                        'today' => $today,
                    ])
                @endforeach
            </div>

            <template id="sale-payment-template">
                @include('admin.sales._payment_row', [
                    'index' => '__INDEX__',
                    'row' => [],
                    'paymentMethodOptions' => $paymentMethodOptions,
                    'today' => $today,
                    'disabled' => true,
                ])
            </template>

            <div class="form-actions">
                <button
                    type="button"
                    class="btn btn-secondary"
                    data-add-row="sale-payments"
                    data-template="sale-payment-template"
                >
                    {{ __('admin.sales.fields.add_payment') }}
                </button>
            </div>
        </section>

        <section class="card field-group">
            <h2>{{ __('admin.sales.sections.withdrawal') }}</h2>
            <input type="hidden" name="confirm_withdrawal" value="0">
            <label class="checkbox" for="sale-confirm-withdrawal">
                <input
                    id="sale-confirm-withdrawal"
                    type="checkbox"
                    name="confirm_withdrawal"
                    value="1"
                    @checked((bool) old('confirm_withdrawal'))
                >
                <span>{{ __('admin.sales.fields.confirm_withdrawal') }}</span>
            </label>
            <p class="field-hint">{{ __('admin.sales.fields.confirm_withdrawal_hint') }}</p>
            @include('partials.errors', ['name' => 'withdrawal'])
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ __('admin.sales.record') }}</button>
            <a href="{{ route('sales.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
@endsection
