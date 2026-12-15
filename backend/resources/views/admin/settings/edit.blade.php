@extends('layouts.app')

@section('title', __('admin.settings.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.settings.title') }}</h1>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('settings.update') }}" class="form-stack" novalidate>
            @csrf
            @method('PUT')

            <div class="field">
                <label for="farm_name">{{ __('admin.settings.farm_name') }}</label>
                <input
                    id="farm_name"
                    name="farm_name"
                    type="text"
                    value="{{ old('farm_name', $values['farm_name'] ?? '') }}"
                    required
                    maxlength="150"
                    class="input"
                    aria-invalid="{{ $errors->has('farm_name') ? 'true' : 'false' }}"
                >
                @include('partials.errors', ['name' => 'farm_name'])
            </div>

            <div class="field">
                <label for="address">{{ __('admin.settings.address') }}</label>
                <textarea
                    id="address"
                    name="address"
                    rows="3"
                    maxlength="500"
                    class="input"
                    aria-invalid="{{ $errors->has('address') ? 'true' : 'false' }}"
                >{{ old('address', $values['address'] ?? '') }}</textarea>
                @include('partials.errors', ['name' => 'address'])
            </div>

            <div class="field">
                <label for="phone">{{ __('admin.settings.phone') }}</label>
                <input
                    id="phone"
                    name="phone"
                    type="text"
                    value="{{ old('phone', $values['phone'] ?? '') }}"
                    maxlength="30"
                    class="input"
                    aria-invalid="{{ $errors->has('phone') ? 'true' : 'false' }}"
                >
                @include('partials.errors', ['name' => 'phone'])
            </div>

            <div class="field">
                <label for="receipt_footer">{{ __('admin.settings.receipt_footer') }}</label>
                <input
                    id="receipt_footer"
                    name="receipt_footer"
                    type="text"
                    value="{{ old('receipt_footer', $values['receipt_footer'] ?? '') }}"
                    maxlength="255"
                    class="input"
                    aria-invalid="{{ $errors->has('receipt_footer') ? 'true' : 'false' }}"
                >
                @include('partials.errors', ['name' => 'receipt_footer'])
            </div>

            <div class="field">
                <label for="voucher_default_days">{{ __('admin.settings.voucher_default_days') }}</label>
                <input
                    id="voucher_default_days"
                    name="voucher_default_days"
                    type="number"
                    min="1"
                    max="365"
                    value="{{ old('voucher_default_days', $values['voucher_default_days'] ?? '90') }}"
                    required
                    class="input"
                    aria-invalid="{{ $errors->has('voucher_default_days') ? 'true' : 'false' }}"
                >
                @include('partials.errors', ['name' => 'voucher_default_days'])
            </div>

            <div class="field">
                <label for="vaccine_reminder_days">{{ __('admin.settings.vaccine_reminder_days') }}</label>
                <input
                    id="vaccine_reminder_days"
                    name="vaccine_reminder_days"
                    type="number"
                    min="0"
                    max="365"
                    value="{{ old('vaccine_reminder_days', $values['vaccine_reminder_days'] ?? '3') }}"
                    required
                    class="input"
                    aria-invalid="{{ $errors->has('vaccine_reminder_days') ? 'true' : 'false' }}"
                >
                @include('partials.errors', ['name' => 'vaccine_reminder_days'])
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.common.save') }}</button>
            </div>
        </form>
    </div>
@endsection
