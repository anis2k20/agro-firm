@extends('layouts.app')

@section('title', __('admin.water_logs.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.water_logs.title') }}</h1>
            <p class="muted">{{ __('admin.water_logs.quick_hint') }}</p>
        </div>
    </div>

    @if ($canManage)
        <section class="card">
            <h2>{{ __('admin.water_logs.quick_entry') }}</h2>
            <p class="field-hint">{{ __('admin.water_logs.quick_hint') }}</p>

            <form method="POST" action="{{ route('water-logs.store') }}" class="form-stack" novalidate>
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="water-logged-on">{{ __('admin.water_logs.fields.date') }}</label>
                        <input
                            id="water-logged-on"
                            type="date"
                            name="logged_on"
                            value="{{ old('logged_on', $today) }}"
                            class="input"
                            max="{{ $today }}"
                            required
                        >
                        @include('partials.errors', ['name' => 'logged_on'])
                    </div>

                    <div class="field">
                        <label for="water-pond">{{ __('admin.water_logs.fields.pond') }}</label>
                        <select id="water-pond" name="pond_id" class="input" required>
                            <option value="">{{ __('admin.common.none') }}</option>
                            @foreach ($pondOptions as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('pond_id') === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'pond_id'])
                    </div>

                    <div class="field">
                        <label for="water-unit">{{ __('admin.water_logs.fields.unit') }}</label>
                        <select id="water-unit" name="livestock_unit_id" class="input">
                            <option value="">{{ __('admin.common.none') }}</option>
                            @foreach ($unitOptions as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('livestock_unit_id') === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'livestock_unit_id'])
                    </div>

                    <div class="field">
                        <label for="water-ph">{{ __('admin.water_logs.fields.ph') }}</label>
                        <input
                            id="water-ph"
                            type="number"
                            name="ph"
                            value="{{ old('ph') }}"
                            class="input"
                            min="0"
                            max="14"
                            step="0.01"
                            inputmode="decimal"
                        >
                        @include('partials.errors', ['name' => 'ph'])
                    </div>

                    <div class="field">
                        <label for="water-temperature">{{ __('admin.water_logs.fields.temperature') }}</label>
                        <input
                            id="water-temperature"
                            type="number"
                            name="temperature_c"
                            value="{{ old('temperature_c') }}"
                            class="input"
                            min="-50"
                            max="100"
                            step="0.1"
                            inputmode="decimal"
                        >
                        @include('partials.errors', ['name' => 'temperature_c'])
                    </div>

                    <div class="field">
                        <label for="water-do">{{ __('admin.water_logs.fields.dissolved_oxygen') }}</label>
                        <input
                            id="water-do"
                            type="number"
                            name="dissolved_oxygen"
                            value="{{ old('dissolved_oxygen') }}"
                            class="input"
                            min="0"
                            max="99.99"
                            step="0.01"
                            inputmode="decimal"
                        >
                        @include('partials.errors', ['name' => 'dissolved_oxygen'])
                    </div>

                    <div class="field field-full">
                        <label for="water-notes">{{ __('admin.water_logs.fields.notes') }}</label>
                        <textarea id="water-notes" name="notes" class="input" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
                        @include('partials.errors', ['name' => 'notes'])
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ __('admin.water_logs.record') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section class="card table-wrap">
        <h2>{{ __('admin.water_logs.list_title') }}</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.water_logs.fields.date') }}</th>
                    <th>{{ __('admin.water_logs.fields.pond') }}</th>
                    <th>{{ __('admin.water_logs.fields.unit') }}</th>
                    <th>{{ __('admin.water_logs.fields.ph') }}</th>
                    <th>{{ __('admin.water_logs.fields.temperature') }}</th>
                    <th>{{ __('admin.water_logs.fields.dissolved_oxygen') }}</th>
                    <th>{{ __('admin.water_logs.fields.notes') }}</th>
                    <th>{{ __('admin.water_logs.fields.created_by') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td data-label="{{ __('admin.water_logs.fields.date') }}">
                            {{ $log->logged_on?->format('d/m/Y') }}
                        </td>
                        <td data-label="{{ __('admin.water_logs.fields.pond') }}">{{ $log->pond?->name ?? '—' }}</td>
                        <td data-label="{{ __('admin.water_logs.fields.unit') }}">
                            @if ($log->livestockUnit)
                                <a href="{{ route('livestock-units.show', $log->livestockUnit) }}">
                                    {{ $log->livestockUnit->code }}
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('admin.water_logs.fields.ph') }}">{{ $log->ph ?? '—' }}</td>
                        <td data-label="{{ __('admin.water_logs.fields.temperature') }}">{{ $log->temperature_c ?? '—' }}</td>
                        <td data-label="{{ __('admin.water_logs.fields.dissolved_oxygen') }}">{{ $log->dissolved_oxygen ?? '—' }}</td>
                        <td data-label="{{ __('admin.water_logs.fields.notes') }}">{{ $log->notes ?: '—' }}</td>
                        <td data-label="{{ __('admin.water_logs.fields.created_by') }}">{{ $log->creator?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-cell">{{ __('admin.water_logs.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @include('partials.pagination', ['paginator' => $logs])
@endsection
