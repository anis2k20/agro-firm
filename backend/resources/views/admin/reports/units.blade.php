@extends('layouts.app')

@section('title', __('admin.reports.units.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.reports.units.title') }}</h1>
            <p class="muted">{{ __('admin.reports.units.subtitle') }}</p>
        </div>
    </div>

    @include('admin.reports._filters', [
        'action' => route('reports.units'),
        'showSector' => true,
        'showUnit' => true,
        'showProduct' => true,
        'showItemType' => false,
    ])

    <section class="card">
        <h2>{{ __('admin.reports.units.sections.shared') }}</h2>
        <dl class="detail-grid">
            <div>
                <dt>{{ __('admin.reports.units.allocation.total_shared') }}</dt>
                <dd>{{ $report['shared']['total_shared'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.units.allocation.allocated') }}</dt>
                <dd>{{ $report['shared']['allocated'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.units.allocation.unallocated') }}</dt>
                <dd>{{ $report['shared']['unallocated'] }}</dd>
            </div>
        </dl>
    </section>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.reports.units.fields.code') }}</th>
                    <th>{{ __('admin.reports.units.fields.sector') }}</th>
                    <th>{{ __('admin.reports.units.fields.status') }}</th>
                    <th>{{ __('admin.reports.units.fields.revenue') }}</th>
                    <th>{{ __('admin.reports.units.fields.purchase') }}</th>
                    <th>{{ __('admin.reports.units.fields.transport') }}</th>
                    <th>{{ __('admin.reports.units.fields.feeding') }}</th>
                    <th>{{ __('admin.reports.units.fields.treatment') }}</th>
                    <th>{{ __('admin.reports.units.fields.direct') }}</th>
                    <th>{{ __('admin.reports.units.fields.shared') }}</th>
                    <th>{{ __('admin.reports.units.fields.total_cost') }}</th>
                    <th>{{ __('admin.reports.units.fields.output_qty') }}</th>
                    <th>{{ __('admin.reports.units.fields.cost_per_unit') }}</th>
                    <th>{{ __('admin.reports.units.fields.profit') }}</th>
                    <th>{{ __('admin.reports.units.fields.invested_so_far') }}</th>
                    <th>{{ __('admin.reports.units.fields.revenue_so_far') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td data-label="{{ __('admin.reports.units.fields.code') }}">
                            @can('livestock_units.view')
                                <a href="{{ route('livestock-units.show', $row['id']) }}">{{ $row['code'] }}</a>
                            @else
                                {{ $row['code'] }}
                            @endcan
                        </td>
                        <td data-label="{{ __('admin.reports.units.fields.sector') }}">{{ $row['sector_label'] }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.status') }}">
                            <span class="badge {{ in_array($row['status'], ['running', 'partially_sold'], true) ? 'badge-success' : 'badge-muted' }}">
                                {{ $row['status_label'] }}
                            </span>
                        </td>
                        <td data-label="{{ __('admin.reports.units.fields.revenue') }}">{{ $row['revenue'] }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.purchase') }}">{{ $row['purchase'] }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.transport') }}">{{ $row['transport'] }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.feeding') }}">{{ $row['feeding'] }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.treatment') }}">{{ $row['treatment'] }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.direct') }}">{{ $row['direct'] }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.shared') }}">{{ $row['shared'] }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.total_cost') }}">{{ $row['total_cost'] }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.output_qty') }}">{{ $row['output_qty'] }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.cost_per_unit') }}">{{ $row['cost_per_unit'] ?? '—' }}</td>
                        <td data-label="{{ __('admin.reports.units.fields.profit') }}">
                            @if ($row['is_final'])
                                {{ $row['profit'] }}
                                @if ($row['is_loss'])
                                    <span class="badge badge-warning">{{ __('admin.reports.farm.loss') }}</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('admin.reports.units.fields.invested_so_far') }}">
                            @if ($row['is_final'])
                                —
                            @else
                                {{ $row['invested_so_far'] }}
                            @endif
                        </td>
                        <td data-label="{{ __('admin.reports.units.fields.revenue_so_far') }}">
                            @if ($row['is_final'])
                                —
                            @else
                                {{ $row['revenue_so_far'] }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="16" class="empty-cell">{{ __('admin.reports.units.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($report['rows'] !== [])
                <tfoot>
                    <tr>
                        <th colspan="3">{{ __('admin.reports.common.total') }}</th>
                        <td>{{ $report['totals']['revenue'] }}</td>
                        <td>{{ $report['totals']['purchase'] }}</td>
                        <td>{{ $report['totals']['transport'] }}</td>
                        <td>{{ $report['totals']['feeding'] }}</td>
                        <td>{{ $report['totals']['treatment'] }}</td>
                        <td>{{ $report['totals']['direct'] }}</td>
                        <td>{{ $report['totals']['shared'] }}</td>
                        <td>{{ $report['totals']['total_cost'] }}</td>
                        <td>{{ $report['totals']['output_qty'] }}</td>
                        <td>—</td>
                        <td>{{ $report['totals']['profit'] }}</td>
                        <td>{{ $report['totals']['invested'] }}</td>
                        <td>{{ $report['totals']['revenue_so_far'] }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endsection
