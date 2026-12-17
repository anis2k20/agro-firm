@extends('layouts.app')

@section('title', __('admin.reports.farm.title'))

@section('content')
    @php
        $summary = $report['summary'];
        $cash = $report['cash'];
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.reports.farm.title') }}</h1>
            <p class="muted">{{ __('admin.reports.farm.subtitle') }}</p>
        </div>
    </div>

    @include('admin.reports._filters', [
        'action' => route('reports.farm'),
        'showSector' => true,
        'showUnit' => true,
        'showProduct' => true,
        'showItemType' => false,
    ])

    <section class="card">
        <h2>{{ __('admin.reports.farm.summary') }}</h2>
        <dl class="detail-grid">
            <div>
                <dt>{{ __('admin.reports.farm.fields.revenue') }}</dt>
                <dd>{{ $summary['revenue'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.purchase') }}</dt>
                <dd>{{ $summary['purchase'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.transport') }}</dt>
                <dd>{{ $summary['transport'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.feeding') }}</dt>
                <dd>{{ $summary['feeding'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.treatment') }}</dt>
                <dd>{{ $summary['treatment'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.direct') }}</dt>
                <dd>{{ $summary['direct'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.shared_allocated') }}</dt>
                <dd>{{ $summary['shared'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.shared_unallocated') }}</dt>
                <dd>{{ $summary['unallocated'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.total_shared') }}</dt>
                <dd>{{ $summary['total_shared'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.total_cost') }}</dt>
                <dd><strong>{{ $summary['total_cost'] }}</strong></dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.investment') }}</dt>
                <dd>{{ $summary['investment'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.revenue_so_far') }}</dt>
                <dd>{{ $summary['revenue_so_far'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.profit_label') }}</dt>
                <dd>
                    <strong>{{ $summary['profit'] }}</strong>
                    @if ($summary['is_loss'])
                        <span class="badge badge-warning">{{ __('admin.reports.farm.loss') }}</span>
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    <section class="card">
        <h2>{{ __('admin.reports.farm.cash') }}</h2>
        <dl class="detail-grid">
            <div>
                <dt>{{ __('admin.reports.farm.fields.collections') }}</dt>
                <dd>{{ $cash['collections'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.cash_refunds') }}</dt>
                <dd>{{ $cash['cash_refunds'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.purchases_paid') }}</dt>
                <dd>{{ $cash['purchases_paid'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.expenses') }}</dt>
                <dd>{{ $cash['expenses'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.spending') }}</dt>
                <dd>{{ $cash['spending'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.farm.fields.net_cash_flow') }}</dt>
                <dd><strong>{{ $cash['net'] }}</strong></dd>
            </div>
        </dl>
    </section>

    @forelse ($report['groups'] as $group)
        <section class="card table-wrap">
            <h2>{{ $group['label'] }}</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.reports.units.fields.code') }}</th>
                        <th>{{ __('admin.reports.units.fields.status') }}</th>
                        <th>{{ __('admin.reports.farm.fields.revenue') }}</th>
                        <th>{{ __('admin.reports.farm.fields.total_cost') }}</th>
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
                            <td data-label="{{ __('admin.reports.farm.fields.revenue') }}">{{ $row['revenue'] }}</td>
                            <td data-label="{{ __('admin.reports.farm.fields.total_cost') }}">{{ $row['total_cost'] }}</td>
                            <td data-label="{{ __('admin.reports.units.fields.profit') }}">
                                @if ($row['is_final']) {{ $row['profit'] }} @else — @endif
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
                        <th colspan="2">{{ __('admin.reports.common.total') }}</th>
                        <td>{{ $group['totals']['revenue'] }}</td>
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
            <p class="empty-cell">{{ __('admin.reports.farm.empty') }}</p>
        </div>
    @endforelse
@endsection
