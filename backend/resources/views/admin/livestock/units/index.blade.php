@extends('layouts.app')

@section('title', __('admin.livestock.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.livestock.title') }}</h1>
        </div>
        @if ($canManage)
            <a href="{{ route('livestock-units.create') }}" class="btn btn-primary">
                {{ __('admin.livestock.new') }}
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('livestock-units.index') }}" class="filter-bar filter-bar-grid" role="search">
        <div class="field">
            <label for="filter-sector">{{ __('admin.livestock.filters.sector') }}</label>
            <select id="filter-sector" name="sector" class="input">
                <option value="">{{ __('admin.common.none') }}</option>
                @foreach ($sectorOptions as $value => $label)
                    <option value="{{ $value }}" @selected((string) $filters['sector'] === (string) $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="filter-status">{{ __('admin.livestock.filters.status') }}</label>
            <select id="filter-status" name="status" class="input">
                <option value="">{{ __('admin.common.none') }}</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected((string) $filters['status'] === (string) $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="filter-species">{{ __('admin.livestock.filters.species') }}</label>
            <select id="filter-species" name="species_id" class="input">
                <option value="">{{ __('admin.common.none') }}</option>
                @foreach ($speciesOptions as $value => $label)
                    <option value="{{ $value }}" @selected((string) $filters['species_id'] === (string) $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-secondary">{{ __('admin.common.filter') }}</button>
            <a href="{{ route('livestock-units.index') }}" class="btn btn-secondary">{{ __('admin.common.reset') }}</a>
        </div>
    </form>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.livestock.fields.code') }}</th>
                    <th>{{ __('admin.livestock.fields.tracking_mode') }}</th>
                    <th>{{ __('admin.livestock.fields.species') }}</th>
                    <th>{{ __('admin.livestock.fields.status') }}</th>
                    <th>{{ __('admin.livestock.fields.quantity') }}</th>
                    <th>{{ __('admin.livestock.fields.started_on') }}</th>
                    <th>{{ __('admin.common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($units as $unit)
                    @php
                        $statusClass = match ($unit->status->value) {
                            'running' => 'badge-success',
                            'partially_sold' => 'badge-warning',
                            default => 'badge-muted',
                        };
                        $speciesLabel = $unit->species
                            ? (app()->getLocale() === 'bn' ? $unit->species->name_bn : $unit->species->name_en)
                            : __('admin.livestock.fields.mixed');
                    @endphp
                    <tr>
                        <td data-label="{{ __('admin.livestock.fields.code') }}">
                            <a href="{{ route('livestock-units.show', $unit) }}">{{ $unit->code }}</a>
                            @if ($unit->tag_no)
                                <div class="muted">{{ $unit->tag_no }}</div>
                            @endif
                        </td>
                        <td data-label="{{ __('admin.livestock.fields.tracking_mode') }}">
                            {{ $unit->tracking_mode->label() }}
                        </td>
                        <td data-label="{{ __('admin.livestock.fields.species') }}">
                            {{ $speciesLabel }}
                            @if ($unit->shed)
                                <div class="muted">{{ $unit->shed->name }}</div>
                            @endif
                            @if ($unit->pond)
                                <div class="muted">{{ $unit->pond->name }}</div>
                            @endif
                        </td>
                        <td data-label="{{ __('admin.livestock.fields.status') }}">
                            <span class="badge {{ $statusClass }}">{{ $unit->status->label() }}</span>
                        </td>
                        <td data-label="{{ __('admin.livestock.fields.quantity') }}">
                            {{ $quantities[$unit->getKey()] ?? '0.000' }}
                        </td>
                        <td data-label="{{ __('admin.livestock.fields.started_on') }}">
                            {{ $unit->started_on?->format('d/m/Y') }}
                        </td>
                        <td data-label="{{ __('admin.common.actions') }}" class="row-actions">
                            <a href="{{ route('livestock-units.show', $unit) }}" class="btn btn-secondary btn-sm">
                                {{ __('admin.common.view') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-cell">{{ __('admin.common.no_records') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $units])
@endsection
