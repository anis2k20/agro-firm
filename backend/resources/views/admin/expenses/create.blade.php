@extends('layouts.app')

@section('title', __('admin.expenses.create_title'))

@section('content')
    @php
        $isShared = (bool) old('is_shared', false);
        $oldPercents = [];
        $oldAllocations = old('allocations', []);
        if (is_array($oldAllocations)) {
            foreach ($oldAllocations as $row) {
                if (is_array($row) && isset($row['sector'])) {
                    $oldPercents[(string) $row['sector']] = is_scalar($row['percent'] ?? null)
                        ? (string) $row['percent']
                        : '';
                }
            }
        }
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.expenses.create_title') }}</h1>
            <p class="muted">{{ __('admin.expenses.create_hint') }}</p>
        </div>
        <a href="{{ route('expenses.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('expenses.store') }}" class="form-stack" novalidate>
            @csrf

            <section class="field-group">
                <h2>{{ __('admin.expenses.sections.details') }}</h2>

                <div class="form-grid">
                    <div class="field">
                        <label for="expense-category">{{ __('admin.expenses.fields.category') }}</label>
                        <select id="expense-category" name="category" class="input" required>
                            <option value="">{{ __('admin.common.none') }}</option>
                            @foreach ($categoryOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'category'])
                    </div>

                    <div class="field">
                        <label for="expense-date">{{ __('admin.expenses.fields.expense_date') }}</label>
                        <input
                            id="expense-date"
                            type="date"
                            name="expense_date"
                            value="{{ old('expense_date', $today) }}"
                            class="input"
                            max="{{ $today }}"
                            required
                        >
                        @include('partials.errors', ['name' => 'expense_date'])
                    </div>

                    <div class="field">
                        <label for="expense-amount">{{ __('admin.expenses.fields.amount') }}</label>
                        <input
                            id="expense-amount"
                            type="number"
                            name="amount"
                            value="{{ old('amount') }}"
                            class="input"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                            required
                        >
                        @include('partials.errors', ['name' => 'amount'])
                    </div>

                    <div class="field">
                        <label for="expense-unit">{{ __('admin.expenses.fields.livestock_unit') }}</label>
                        <div data-direct-unit-group @if ($isShared) hidden @endif>
                            <select id="expense-unit" name="livestock_unit_id" class="input" @if ($isShared) disabled @endif>
                                <option value="">{{ __('admin.common.none') }}</option>
                                @foreach ($unitOptions as $value => $label)
                                    <option value="{{ $value }}" @selected((string) old('livestock_unit_id') === (string) $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @include('partials.errors', ['name' => 'livestock_unit_id'])
                    </div>

                    <div class="field field-full">
                        <label for="expense-description">{{ __('admin.expenses.fields.description') }}</label>
                        <textarea
                            id="expense-description"
                            name="description"
                            class="input"
                            rows="3"
                            maxlength="2000"
                            required
                        >{{ old('description') }}</textarea>
                        @include('partials.errors', ['name' => 'description'])
                    </div>

                    <div class="field field-full">
                        <input type="hidden" name="is_shared" value="0">
                        <label class="checkbox">
                            <input
                                type="checkbox"
                                name="is_shared"
                                value="1"
                                data-shared-toggle
                                @checked($isShared)
                            >
                            <span>{{ __('admin.expenses.fields.is_shared') }}</span>
                        </label>
                        <p class="field-hint">{{ __('admin.expenses.fields.is_shared_hint') }}</p>
                        @include('partials.errors', ['name' => 'is_shared'])
                    </div>
                </div>
            </section>

            <section class="field-group" data-shared-allocations @if (! $isShared) hidden @endif>
                <h2>{{ __('admin.expenses.sections.allocations') }}</h2>
                @include('partials.errors', ['name' => 'allocations'])

                <div class="form-grid">
                    @foreach ($sectorOptions as $sector => $label)
                        @php $index = $loop->index; @endphp
                        <div class="field">
                            <label for="expense-alloc-percent-{{ $index }}">{{ $label }}</label>
                            <input type="hidden" name="allocations[{{ $index }}][sector]" value="{{ $sector }}" @disabled(! $isShared)>
                            <input
                                id="expense-alloc-percent-{{ $index }}"
                                type="number"
                                name="allocations[{{ $index }}][percent]"
                                value="{{ $oldPercents[(string) $sector] ?? '' }}"
                                class="input"
                                min="0"
                                max="100"
                                step="0.01"
                                inputmode="decimal"
                                @disabled(! $isShared)
                            >
                        </div>
                    @endforeach
                </div>
            </section>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ __('admin.common.save') }}</button>
                <a href="{{ route('expenses.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
