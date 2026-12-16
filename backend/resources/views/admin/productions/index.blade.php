@extends('layouts.app')

@section('title', __('admin.productions.title'))

@section('content')
    @php
        $locale = app()->getLocale();
        $colspan = 7 + ($canVoid ? 1 : 0);
        $allDates = $date === 'all';
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.productions.title') }}</h1>
            <p class="muted">{{ __('admin.productions.quick_hint') }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('productions.index') }}" class="filter-bar" role="search">
        <label class="sr-only" for="production-filter-date">{{ __('admin.productions.fields.date') }}</label>
        <input
            id="production-filter-date"
            type="date"
            name="date"
            value="{{ $allDates ? '' : $date }}"
            class="input"
            max="{{ $today }}"
        >

        <label class="sr-only" for="production-filter-unit">{{ __('admin.productions.fields.unit') }}</label>
        <select id="production-filter-unit" name="livestock_unit_id" class="input">
            <option value="">{{ __('admin.common.none') }}</option>
            @foreach ($unitOptions as $value => $label)
                <option value="{{ $value }}" @selected((string) $selectedUnitId === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-secondary">{{ __('admin.common.filter') }}</button>
        @if ($allDates || $selectedUnitId !== null)
            <a href="{{ route('productions.index') }}" class="btn btn-secondary">{{ __('admin.common.reset') }}</a>
        @endif
        @if (! $allDates)
            <a href="{{ route('productions.index', ['date' => 'all']) }}" class="btn btn-secondary">
                {{ __('admin.productions.all_dates') }}
            </a>
        @endif
    </form>

    @if ($canManage)
        <section class="card">
            <h2>{{ __('admin.productions.quick_entry') }}</h2>
            <p class="field-hint">{{ __('admin.productions.quick_hint') }}</p>

            @if ($productOptions === [])
                <p class="muted">{{ __('admin.productions.no_lot_products') }}</p>
            @else
                <form method="POST" action="{{ route('productions.store') }}" class="form-stack" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="production-date">{{ __('admin.productions.fields.date') }}</label>
                            <input
                                id="production-date"
                                type="date"
                                name="produced_on"
                                value="{{ old('produced_on', $today) }}"
                                class="input"
                                max="{{ $today }}"
                                required
                            >
                            @include('partials.errors', ['name' => 'produced_on'])
                        </div>

                        <div class="field">
                            <label for="production-unit">{{ __('admin.productions.fields.unit') }}</label>
                            <select id="production-unit" name="livestock_unit_id" class="input" required>
                                <option value="">{{ __('admin.common.none') }}</option>
                                @foreach ($unitOptions as $value => $label)
                                    <option
                                        value="{{ $value }}"
                                        @selected((string) old('livestock_unit_id', $selectedUnitId) === (string) $value)
                                    >{{ $label }}</option>
                                @endforeach
                            </select>
                            @include('partials.errors', ['name' => 'livestock_unit_id'])
                        </div>

                        <div class="field">
                            <label for="production-product">{{ __('admin.productions.fields.product') }}</label>
                            <select id="production-product" name="product_id" class="input" required>
                                <option value="">{{ __('admin.common.none') }}</option>
                                @foreach ($productOptions as $value => $label)
                                    <option value="{{ $value }}" @selected((string) old('product_id') === (string) $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @include('partials.errors', ['name' => 'product_id'])
                        </div>

                        <div class="field">
                            <label for="production-quantity">{{ __('admin.productions.fields.quantity') }}</label>
                            <input
                                id="production-quantity"
                                type="number"
                                name="quantity"
                                value="{{ old('quantity') }}"
                                class="input"
                                min="0"
                                step="0.001"
                                inputmode="decimal"
                                required
                            >
                            @include('partials.errors', ['name' => 'quantity'])
                        </div>

                        <div class="field field-full">
                            <label for="production-notes">{{ __('admin.productions.fields.notes') }}</label>
                            <textarea id="production-notes" name="notes" class="input" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
                            @include('partials.errors', ['name' => 'notes'])
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">{{ __('admin.productions.record') }}</button>
                    </div>
                </form>
            @endif
        </section>
    @endif

    @include('partials.errors', ['name' => 'production'])

    <section class="card table-wrap">
        <h2>
            @if ($allDates)
                {{ __('admin.productions.all_dates_title') }}
            @else
                {{ __('admin.productions.list_title', ['date' => \Illuminate\Support\Carbon::parse($date)->format('d/m/Y')]) }}
            @endif
        </h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.productions.fields.date') }}</th>
                    <th>{{ __('admin.productions.fields.unit') }}</th>
                    <th>{{ __('admin.productions.fields.product') }}</th>
                    <th>{{ __('admin.productions.fields.quantity') }}</th>
                    <th>{{ __('admin.productions.fields.lot_remaining') }}</th>
                    <th>{{ __('admin.productions.fields.notes') }}</th>
                    <th>{{ __('admin.productions.fields.status') }}</th>
                    @if ($canVoid)
                        <th>{{ __('admin.common.actions') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($productions as $production)
                    <tr class="{{ $production->isVoided() ? 'row-voided' : '' }}">
                        <td data-label="{{ __('admin.productions.fields.date') }}">
                            {{ $production->produced_on?->format('d/m/Y') }}
                        </td>
                        <td data-label="{{ __('admin.productions.fields.unit') }}">
                            @if ($production->livestockUnit)
                                <a href="{{ route('livestock-units.show', $production->livestockUnit) }}">
                                    {{ $production->livestockUnit->code }}
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('admin.productions.fields.product') }}">
                            {{ $production->product ? ($locale === 'bn' ? $production->product->name_bn : $production->product->name_en) : '—' }}
                            @if ($production->product)
                                <div class="muted">{{ $production->product->base_unit->label() }}</div>
                            @endif
                        </td>
                        <td data-label="{{ __('admin.productions.fields.quantity') }}">{{ $production->quantity }}</td>
                        <td data-label="{{ __('admin.productions.fields.lot_remaining') }}">
                            {{ $production->lot?->quantity_remaining ?? '—' }}
                        </td>
                        <td data-label="{{ __('admin.productions.fields.notes') }}">{{ $production->notes ?: '—' }}</td>
                        <td data-label="{{ __('admin.productions.fields.status') }}">
                            @if ($production->isVoided())
                                <span class="badge badge-muted">{{ __('admin.productions.fields.voided') }}</span>
                                <div class="muted">{{ $production->void_reason }}</div>
                                <div class="muted">{{ $production->voided_at?->format('d/m/Y H:i') }}</div>
                            @else
                                <span class="badge badge-success">{{ __('admin.common.active') }}</span>
                            @endif
                        </td>
                        @if ($canVoid)
                            <td data-label="{{ __('admin.common.actions') }}">
                                @if (! $production->isVoided())
                                    <form
                                        method="POST"
                                        action="{{ route('productions.void', $production) }}"
                                        class="inline-form"
                                        data-confirm="{{ __('admin.common.confirm_delete') }}"
                                    >
                                        @csrf
                                        <label class="sr-only" for="production-void-{{ $production->id }}">
                                            {{ __('admin.productions.fields.void_reason') }}
                                        </label>
                                        <input
                                            id="production-void-{{ $production->id }}"
                                            type="text"
                                            name="void_reason"
                                            class="input input-sm"
                                            minlength="3"
                                            maxlength="200"
                                            required
                                            placeholder="{{ __('admin.productions.fields.void_reason') }}"
                                        >
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            {{ __('admin.productions.fields.void_action') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $colspan }}" class="empty-cell">{{ __('admin.productions.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @include('partials.pagination', ['paginator' => $productions])
@endsection
