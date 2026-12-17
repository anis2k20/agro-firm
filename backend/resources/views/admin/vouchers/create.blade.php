@extends('layouts.app')

@section('title', __('admin.vouchers.create_title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.vouchers.create_title') }}</h1>
            <p class="muted">{{ __('admin.vouchers.create_hint') }}</p>
        </div>
        <a href="{{ route('vouchers.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('vouchers.store') }}" class="form-stack" novalidate>
            @csrf

            <div class="form-grid">
                <div class="field">
                    <label for="voucher-customer">{{ __('admin.vouchers.fields.customer') }}</label>
                    <select id="voucher-customer" name="customer_id" class="input" required>
                        <option value="">{{ __('admin.common.none') }}</option>
                        @foreach ($customerOptions as $value => $label)
                            <option
                                value="{{ $value }}"
                                @selected((string) old('customer_id', $selectedCustomerId) === (string) $value)
                            >
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'customer_id'])
                </div>

                <div class="field">
                    <label for="voucher-amount">{{ __('admin.vouchers.fields.amount') }}</label>
                    <input
                        id="voucher-amount"
                        type="number"
                        name="amount"
                        value="{{ old('amount') }}"
                        class="input"
                        min="0.01"
                        step="0.01"
                        inputmode="decimal"
                        required
                    >
                    @include('partials.errors', ['name' => 'amount'])
                </div>

                <div class="field">
                    <label for="voucher-issued-on">{{ __('admin.vouchers.fields.issued_on') }}</label>
                    <input
                        id="voucher-issued-on"
                        type="date"
                        name="issued_on"
                        value="{{ old('issued_on', $today) }}"
                        class="input"
                        max="{{ $today }}"
                        required
                    >
                    @include('partials.errors', ['name' => 'issued_on'])
                </div>

                <div class="field">
                    <label for="voucher-expires-on">{{ __('admin.vouchers.fields.expires_on') }}</label>
                    <input
                        id="voucher-expires-on"
                        type="date"
                        name="expires_on"
                        value="{{ old('expires_on', $defaultExpiresOn) }}"
                        class="input"
                        min="{{ old('issued_on', $today) }}"
                    >
                    <p class="field-hint">{{ __('admin.vouchers.fields.expires_on_hint') }}</p>
                    @include('partials.errors', ['name' => 'expires_on'])
                </div>

                <div class="field field-full">
                    <label for="voucher-notes">{{ __('admin.vouchers.fields.notes') }}</label>
                    <textarea id="voucher-notes" name="notes" class="input" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
                    @include('partials.errors', ['name' => 'notes'])
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.vouchers.new') }}</button>
                <a href="{{ route('vouchers.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
