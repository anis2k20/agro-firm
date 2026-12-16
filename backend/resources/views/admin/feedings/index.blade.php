@extends('layouts.app')

@section('title', __('admin.feedings.title'))

@section('content')
    @php
        $locale = app()->getLocale();
        $colspan = 6 + ($canSeeCosts ? 2 : 0) + ($canVoid ? 1 : 0);
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.feedings.title') }}</h1>
            <p class="muted">{{ __('admin.feedings.quick_hint') }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('feedings.index') }}" class="filter-bar" role="search">
        <label class="sr-only" for="feeding-filter-unit">{{ __('admin.feedings.fields.unit') }}</label>
        <select id="feeding-filter-unit" name="livestock_unit_id" class="input">
            <option value="">{{ __('admin.common.none') }}</option>
            @foreach ($unitOptions as $value => $label)
                <option value="{{ $value }}" @selected((string) $selectedUnitId === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('admin.common.filter') }}</button>
        @if ($selectedUnitId !== null)
            <a href="{{ route('feedings.index') }}" class="btn btn-secondary">{{ __('admin.common.reset') }}</a>
        @endif
    </form>

    @if ($canManage)
        <section class="card">
            <h2>{{ __('admin.feedings.quick_entry') }}</h2>
            <p class="field-hint">{{ __('admin.feedings.quick_hint') }}</p>

            <form method="POST" action="{{ route('feedings.store') }}" class="form-stack" novalidate>
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="feeding-fed-on">{{ __('admin.feedings.fields.date') }}</label>
                        <input
                            id="feeding-fed-on"
                            type="date"
                            name="fed_on"
                            value="{{ old('fed_on', $today) }}"
                            class="input"
                            max="{{ $today }}"
                            required
                        >
                        @include('partials.errors', ['name' => 'fed_on'])
                    </div>

                    <div class="field">
                        <label for="feeding-unit">{{ __('admin.feedings.fields.unit') }}</label>
                        <select id="feeding-unit" name="livestock_unit_id" class="input" required>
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
                        <label for="feeding-item">{{ __('admin.feedings.fields.item') }}</label>
                        <select id="feeding-item" name="item_id" class="input" required>
                            <option value="">{{ __('admin.common.none') }}</option>
                            @foreach ($itemOptions as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('item_id') === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'item_id'])
                    </div>

                    <div class="field">
                        <label for="feeding-quantity">{{ __('admin.feedings.fields.quantity') }}</label>
                        <input
                            id="feeding-quantity"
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
                        <label for="feeding-notes">{{ __('admin.feedings.fields.notes') }}</label>
                        <textarea id="feeding-notes" name="notes" class="input" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
                        @include('partials.errors', ['name' => 'notes'])
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ __('admin.feedings.record') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section class="card table-wrap">
        <h2>{{ __('admin.feedings.list_title') }}</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.feedings.fields.date') }}</th>
                    <th>{{ __('admin.feedings.fields.unit') }}</th>
                    <th>{{ __('admin.feedings.fields.item') }}</th>
                    <th>{{ __('admin.feedings.fields.quantity') }}</th>
                    @if ($canSeeCosts)
                        <th>{{ __('admin.feedings.fields.unit_cost') }}</th>
                        <th>{{ __('admin.feedings.fields.total_cost') }}</th>
                    @endif
                    <th>{{ __('admin.feedings.fields.notes') }}</th>
                    <th>{{ __('admin.feedings.fields.status') }}</th>
                    @if ($canVoid)
                        <th>{{ __('admin.common.actions') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($feedings as $feeding)
                    <tr class="{{ $feeding->isVoided() ? 'row-voided' : '' }}">
                        <td data-label="{{ __('admin.feedings.fields.date') }}">
                            {{ $feeding->fed_on?->format('d/m/Y') }}
                        </td>
                        <td data-label="{{ __('admin.feedings.fields.unit') }}">
                            @if ($feeding->livestockUnit)
                                <a href="{{ route('livestock-units.show', $feeding->livestockUnit) }}">
                                    {{ $feeding->livestockUnit->code }}
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('admin.feedings.fields.item') }}">
                            {{ $feeding->item ? ($locale === 'bn' ? $feeding->item->name_bn : $feeding->item->name_en) : '—' }}
                        </td>
                        <td data-label="{{ __('admin.feedings.fields.quantity') }}">{{ $feeding->quantity }}</td>
                        @if ($canSeeCosts)
                            <td data-label="{{ __('admin.feedings.fields.unit_cost') }}">{{ $feeding->unit_cost }}</td>
                            <td data-label="{{ __('admin.feedings.fields.total_cost') }}">{{ $feeding->total_cost }}</td>
                        @endif
                        <td data-label="{{ __('admin.feedings.fields.notes') }}">{{ $feeding->notes ?: '—' }}</td>
                        <td data-label="{{ __('admin.feedings.fields.status') }}">
                            @if ($feeding->isVoided())
                                <span class="badge badge-muted">{{ __('admin.feedings.fields.voided') }}</span>
                                <div class="muted">{{ $feeding->void_reason }}</div>
                                <div class="muted">{{ $feeding->voided_at?->format('d/m/Y H:i') }}</div>
                            @else
                                <span class="badge badge-success">{{ __('admin.common.active') }}</span>
                            @endif
                        </td>
                        @if ($canVoid)
                            <td data-label="{{ __('admin.common.actions') }}">
                                @if (! $feeding->isVoided())
                                    <form
                                        method="POST"
                                        action="{{ route('feedings.void', $feeding) }}"
                                        class="inline-form"
                                        data-confirm="{{ __('admin.common.confirm_delete') }}"
                                    >
                                        @csrf
                                        <label class="sr-only" for="feeding-void-{{ $feeding->id }}">
                                            {{ __('admin.feedings.fields.void_reason') }}
                                        </label>
                                        <input
                                            id="feeding-void-{{ $feeding->id }}"
                                            type="text"
                                            name="void_reason"
                                            class="input input-sm"
                                            minlength="3"
                                            maxlength="200"
                                            required
                                            placeholder="{{ __('admin.feedings.fields.void_reason') }}"
                                        >
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            {{ __('admin.feedings.fields.void_action') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $colspan }}" class="empty-cell">{{ __('admin.feedings.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @include('partials.pagination', ['paginator' => $feedings])
@endsection
