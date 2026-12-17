@extends('layouts.app')

@section('title', __('admin.reports.fcr.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.reports.fcr.title') }}</h1>
            <p class="muted">{{ __('admin.reports.fcr.subtitle') }}</p>
        </div>
    </div>

    @include('admin.reports._filters', [
        'action' => route('reports.fcr'),
        'showSector' => true,
        'showUnit' => true,
        'showProduct' => false,
        'showItemType' => false,
    ])

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.reports.fcr.fields.unit') }}</th>
                    <th>{{ __('admin.reports.fcr.fields.sector') }}</th>
                    <th>{{ __('admin.reports.fcr.fields.status') }}</th>
                    <th>{{ __('admin.reports.fcr.fields.feed_kg') }}</th>
                    <th>{{ __('admin.reports.fcr.fields.initial_biomass') }}</th>
                    <th>{{ __('admin.reports.fcr.fields.sold_weight') }}</th>
                    <th>{{ __('admin.reports.fcr.fields.estimated_biomass') }}</th>
                    <th>{{ __('admin.reports.fcr.fields.latest_avg_weight') }}</th>
                    <th>{{ __('admin.reports.fcr.fields.alive_qty') }}</th>
                    <th>{{ __('admin.reports.fcr.fields.gain') }}</th>
                    <th>{{ __('admin.reports.fcr.fields.fcr') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td data-label="{{ __('admin.reports.fcr.fields.unit') }}">{{ $row['code'] }}</td>
                        <td data-label="{{ __('admin.reports.fcr.fields.sector') }}">{{ $row['sector_label'] }}</td>
                        <td data-label="{{ __('admin.reports.fcr.fields.status') }}">{{ $row['status_label'] }}</td>
                        <td data-label="{{ __('admin.reports.fcr.fields.feed_kg') }}">{{ $row['feed_kg'] }}</td>
                        <td data-label="{{ __('admin.reports.fcr.fields.initial_biomass') }}">
                            {{ $row['initial_biomass'] ?? '—' }}
                        </td>
                        <td data-label="{{ __('admin.reports.fcr.fields.sold_weight') }}">{{ $row['sold_weight'] }}</td>
                        <td data-label="{{ __('admin.reports.fcr.fields.estimated_biomass') }}">
                            {{ $row['estimated_biomass'] ?? '—' }}
                        </td>
                        <td data-label="{{ __('admin.reports.fcr.fields.latest_avg_weight') }}">
                            {{ $row['latest_avg_weight'] ?? '—' }}
                        </td>
                        <td data-label="{{ __('admin.reports.fcr.fields.alive_qty') }}">{{ $row['alive_qty'] }}</td>
                        <td data-label="{{ __('admin.reports.fcr.fields.gain') }}">{{ $row['gain'] ?? '—' }}</td>
                        <td data-label="{{ __('admin.reports.fcr.fields.fcr') }}">{{ $row['fcr'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="empty-cell">{{ __('admin.reports.fcr.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($report['rows'] !== [])
                <tfoot>
                    <tr>
                        <th colspan="3">{{ __('admin.reports.common.total') }}</th>
                        <td>{{ $report['totals']['feed_kg'] }}</td>
                        <td>—</td>
                        <td>—</td>
                        <td>—</td>
                        <td>—</td>
                        <td>—</td>
                        <td>{{ $report['totals']['gain'] }}</td>
                        <td>{{ $report['totals']['fcr'] ?? '—' }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endsection
