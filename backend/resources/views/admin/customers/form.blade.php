@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $title }}</h1>
            <p class="muted">{{ __('admin.customers.form_hint') }}</p>
        </div>
        <a href="{{ route('customers.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <div class="card">
        <form
            method="POST"
            action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}"
            class="form-stack"
            novalidate
        >
            @csrf
            @if ($customer->exists)
                @method('PUT')
            @endif

            <div class="form-grid">
                <div class="field">
                    <label for="customer-name">{{ __('admin.customers.fields.name') }}</label>
                    <input
                        id="customer-name"
                        type="text"
                        name="name"
                        value="{{ old('name', $customer->name) }}"
                        class="input"
                        maxlength="150"
                        required
                    >
                    @include('partials.errors', ['name' => 'name'])
                </div>

                <div class="field">
                    <label for="customer-phone">{{ __('admin.customers.fields.phone') }}</label>
                    <input
                        id="customer-phone"
                        type="tel"
                        name="phone"
                        value="{{ old('phone', $customer->phone) }}"
                        class="input"
                        maxlength="30"
                        inputmode="tel"
                    >
                    @include('partials.errors', ['name' => 'phone'])
                </div>

                @if ($canSetCreditLimit)
                    <div class="field">
                        <label for="customer-credit-limit">{{ __('admin.customers.fields.credit_limit') }}</label>
                        <input
                            id="customer-credit-limit"
                            type="number"
                            name="credit_limit"
                            value="{{ old('credit_limit', $customer->credit_limit ?? '0.00') }}"
                            class="input"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                        >
                        <p class="field-hint">{{ __('admin.customers.fields.credit_limit_hint') }}</p>
                        @include('partials.errors', ['name' => 'credit_limit'])
                    </div>
                @endif

                <div class="field">
                    <input type="hidden" name="is_active" value="0">
                    <label class="checkbox" for="customer-active">
                        <input
                            id="customer-active"
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked((bool) old('is_active', $customer->is_active ?? true))
                        >
                        <span>{{ __('admin.customers.fields.is_active') }}</span>
                    </label>
                    @include('partials.errors', ['name' => 'is_active'])
                </div>

                <div class="field field-full">
                    <label for="customer-address">{{ __('admin.customers.fields.address') }}</label>
                    <textarea
                        id="customer-address"
                        name="address"
                        class="input"
                        rows="2"
                        maxlength="2000"
                    >{{ old('address', $customer->address) }}</textarea>
                    @include('partials.errors', ['name' => 'address'])
                </div>

                <div class="field field-full">
                    <label for="customer-notes">{{ __('admin.customers.fields.notes') }}</label>
                    <textarea
                        id="customer-notes"
                        name="notes"
                        class="input"
                        rows="3"
                        maxlength="2000"
                    >{{ old('notes', $customer->notes) }}</textarea>
                    @include('partials.errors', ['name' => 'notes'])
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.common.save') }}</button>
                <a href="{{ route('customers.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
