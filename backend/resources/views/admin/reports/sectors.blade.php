@extends('layouts.app')

@section('title', __('admin.reports.sectors.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.reports.sectors.title') }}</h1>
            <p class="muted">{{ __('admin.reports.sectors.subtitle') }}</p>
        </div>
    </div>

    @include('admin.reports._filters', [
        'action' => route('reports.sectors'),
        'showSector' => true,
        'showUnit' => true,
        'showProduct' => true,
        'showItemType' => false,
    ])

    @forelse ($report['groups'] as $group)
        <section class="card table-wrap">
            <h2>{{ $group['label'] }}</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.reports.units.fields.code') }}</th>
                        <th>{{ __('admin.reports.units.fields.status') }}</th>
                        <th>{{ __('admin.reports.units.fields.revenue') }}</th>
                        <th>{{ __('admin.reports.units.fields.purchase') }}</th>
                        <th>{{ __('admin.reports.units.fields.transport') }}</th>
                        <th>{{ __('admin.reports.units.fields.feeding') }}</th>
                        <th>{{ __('admin.reports.units.fields.treatment') }}</th>
                        <th>{{ __('admin.reports.units.fields.direct') }}</th>
                        <th>{{ __('admin.reports.units.fields.shared') }}</th>
                        <th>{{ __('admin.reports.units.fields.total_cost') }}</th>
                        <th>{{ __('admin.reports.units.fields.profit') }}</th>
                        <th>{{ __('admin.reports.units.fields.invested_so_far') }}</th>
                        <th>{{ __('admin.reports.units.fields.revenue_so_far') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['rows'] as $row)
                        <tr>
                            <td data-label="{{ __('admin.reports.units.fields.code') }}">
                                @can('livestock_units.view')
                                    <a href="{{ route('livestock-units.show', $row['id']) }}">{{ $row['code'] }}</a>
                                @else
                                    {{ $row['code'] }}
                                @endcan
                            </td>
                            <td data-label="{{ __('admin.reports.units.fields.status') }}">{{ $row['status_label'] }}</td>
                            <td data-label="{{ __('admin.reports.units.fields.revenue') }}">{{ $row['revenue'] }}</td>
                            <td data-label="{{ __('admin.reports.units.fields.purchase') }}">{{ $row['purchase'] }}</td>
                            <td data-label="{{ __('admin.reports.units.fields.transport') }}">{{ $row['transport'] }}</td>
                            <td data-label="{{ __('admin.reports.units.fields.feeding') }}">{{ $row['feeding'] }}</td>
                            <td data-label="{{ __('admin.reports.units.fields.treatment') }}">{{ $row['treatment'] }}</td>
                            <td data-label="{{ __('admin.reports.units.fields.direct') }}">{{ $row['direct'] }}</td>
                            <td data-label="{{ __('admin.reports.units.fields.shared') }}">{{ $row['shared'] }}</td>
                            <td data-label="{{ __('admin.reports.units.fields.total_cost') }}">{{ $row['total_cost'] }}</td>
                            <td data-label="{{ __('admin.reports.units.fields.profit') }}">
                                @if ($row['is_final'])
                                    {{ $row['profit'] }}
                                @else
                                    —
                                @endif
                            </td>
                            <td data-label="{{ __('admin.reports.units.fields.invested_so_far') }}">
                                @if ($row['is_final']) — @else {{ $row['invested_so_far'] }} @endif
                            </td>
                            <td data-label="{{ __('admin.reports.units.fields.revenue_so_far') }}">
                                @if ($row['is_final']) — @else {{ $row['revenue_so_far'] }} @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">{{ __('admin.reports.sectors.sector_total', ['sector' => $group['label']]) }}</th>
                        <td>{{ $group['totals']['revenue'] }}</td>
                        <td>{{ $group['totals']['purchase'] }}</td>
                        <td>{{ $group['totals']['transport'] }}</td>
                        <td>{{ $group['totals']['feeding'] }}</td>
                        <td>{{ $group['totals']['treatment'] }}</td>
                        <td>{{ $group['totals']['direct'] }}</td>
                        <td>{{ $group['totals']['shared'] }}</td>
                        <td>{{ $group['totals']['total_cost'] }}</td>
                        <td>{{ $group['totals']['profit'] }}</td>
                        <td>{{ $group['totals']['invested'] }}</td>
                        <td>{{ $group['totals']['revenue_so_far'] }}</td>
                    </tr>
                </tfoot>
            </table>
        </section>
    @empty
        <div class="card">
            <p class="empty-cell">{{ __('admin.reports.sectors.empty') }}</p>
        </div>
    @endforelse
@endsection
