@extends('layouts.app')

@section('title', __('admin.purchases.create_title'))

@section('content')
    @php
        $rows = old('items');
        if (! is_array($rows) || $rows === []) {
            $rows = [[
                'item_id' => '',
                'quantity' => '',
                'unit_price' => '',
            ]];
        }
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.purchases.create_title') }}</h1>
            <p class="muted">{{ __('admin.purchases.create_hint') }}</p>
        </div>
        <a href="{{ route('purchases.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('purchases.store') }}" class="form-stack" novalidate>
            @csrf

            <section class="field-group">
                <h2>{{ __('admin.purchases.sections.summary') }}</h2>

                <div class="form-grid">
                    <div class="field">
                        <label for="supplier_id">{{ __('admin.purchases.fields.supplier') }}</label>
                        <select id="supplier_id" name="supplier_id" class="input" required>
                            <option value="">{{ __('admin.common.none') }}</option>
                            @foreach ($supplierOptions as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('supplier_id') === (string) $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'supplier_id'])
                    </div>

                    <div class="field">
                        <label for="purchased_on">{{ __('admin.purchases.fields.purchased_on') }}</label>
                        <input
                            id="purchased_on"
                            type="date"
                            name="purchased_on"
                            value="{{ old('purchased_on', $today) }}"
                            class="input"
                            max="{{ $today }}"
                            required
                            aria-invalid="{{ $errors->has('purchased_on') ? 'true' : 'false' }}"
                        >
                        @include('partials.errors', ['name' => 'purchased_on'])
                    </div>

                    <div class="field">
                        <label for="paid_amount">{{ __('admin.purchases.fields.paid_amount') }}</label>
                        <input
                            id="paid_amount"
                            type="number"
                            name="paid_amount"
                            value="{{ old('paid_amount', '0.00') }}"
                            class="input"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                            required
                            aria-invalid="{{ $errors->has('paid_amount') ? 'true' : 'false' }}"
                        >
                        @include('partials.errors', ['name' => 'paid_amount'])
                    </div>

                    <div class="field field-full">
                        <label for="notes">{{ __('admin.purchases.fields.notes') }}</label>
                        <textarea
                            id="notes"
                            name="notes"
                            class="input"
                            rows="3"
                            maxlength="2000"
                        >{{ old('notes') }}</textarea>
                        @include('partials.errors', ['name' => 'notes'])
                    </div>
                </div>
            </section>

            <section class="field-group">
                <h2>{{ __('admin.purchases.sections.items') }}</h2>
                @include('partials.errors', ['name' => 'items'])

                <div class="stockings-list" data-rows-container="purchase-items">
                    @foreach ($rows as $index => $row)
                        @include('admin.purchases._item_row', [
                            'index' => $index,
                            'row' => is_array($row) ? $row : [],
                            'itemOptions' => $itemOptions,
                        ])
                    @endforeach
                </div>

                <template id="purchase-item-template">
                    @include('admin.purchases._item_row', [
                        'index' => '__INDEX__',
                        'row' => [],
                        'itemOptions' => $itemOptions,
                        'disabled' => true,
                    ])
                </template>

                <div class="form-actions">
                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-add-row="purchase-items"
                        data-template="purchase-item-template"
                    >
                        {{ __('admin.purchases.fields.add_item') }}
                    </button>
                </div>
            </section>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.common.save') }}</button>
                <a href="{{ route('purchases.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
