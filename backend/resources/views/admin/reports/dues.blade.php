@extends('layouts.app')

@section('title', __('admin.reports.dues.title'))

@section('content')
    @php
        $columnCount = 4 + ($report['has_activity'] ? 2 : 0) + ($report['include_credit_limit'] ? 1 : 0);
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.reports.dues.title') }}</h1>
            <p class="muted">{{ __('admin.reports.dues.subtitle') }}</p>
        </div>
    </div>

    @include('admin.reports._filters', [
        'action' => route('reports.dues'),
        'showSector' => false,
        'showUnit' => false,
        'showProduct' => false,
        'showItemType' => false,
    ])

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.reports.dues.fields.customer') }}</th>
                    <th>{{ __('admin.reports.dues.fields.phone') }}</th>
                    <th>{{ __('admin.reports.dues.fields.current_due') }}</th>
                    <th>{{ __('admin.reports.dues.fields.open_invoices') }}</th>
                    @if ($report['include_credit_limit'])
                        <th>{{ __('admin.reports.dues.fields.credit_limit') }}</th>
                    @endif
                    @if ($report['has_activity'])
                        <th>{{ __('admin.reports.dues.fields.period_debit') }}</th>
                        <th>{{ __('admin.reports.dues.fields.period_credit') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td data-label="{{ __('admin.reports.dues.fields.customer') }}">
                            @can('customers.view')
                                <a href="{{ route('customers.show', $row['customer_id']) }}">{{ $row['name'] }}</a>
                            @else
                                {{ $row['name'] }}
                            @endcan
                        </td>
                        <td data-label="{{ __('admin.reports.dues.fields.phone') }}">{{ $row['phone'] ?: '—' }}</td>
                        <td data-label="{{ __('admin.reports.dues.fields.current_due') }}">
                            <strong>{{ $row['current_due'] }}</strong>
                        </td>
                        <td data-label="{{ __('admin.reports.dues.fields.open_invoices') }}">{{ $row['open_invoices'] }}</td>
                        @if ($report['include_credit_limit'])
                            <td data-label="{{ __('admin.reports.dues.fields.credit_limit') }}">
                                {{ $row['credit_limit'] ?? '—' }}
                            </td>
                        @endif
                        @if ($report['has_activity'])
                            <td data-label="{{ __('admin.reports.dues.fields.period_debit') }}">{{ $row['period_debit'] }}</td>
                            <td data-label="{{ __('admin.reports.dues.fields.period_credit') }}">{{ $row['period_credit'] }}</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $columnCount }}" class="empty-cell">{{ __('admin.reports.dues.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($report['rows'] !== [])
                <tfoot>
                    <tr>
                        <th colspan="2">{{ __('admin.reports.dues.totals') }}</th>
                        <td>{{ $report['totals']['total_due'] }}</td>
                        <td>{{ $report['totals']['open_invoices'] }}</td>
                        @if ($report['include_credit_limit'])
                            <td>—</td>
                        @endif
                        @if ($report['has_activity'])
                            <td>{{ $report['totals']['period_debit'] }}</td>
                            <td>{{ $report['totals']['period_credit'] }}</td>
                        @endif
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endsection
