@extends('layouts.app')

@section('title', __('admin.reports.sales.title'))

@section('content')
    @php
        $totals = $report['totals'];
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.reports.sales.title') }}</h1>
            <p class="muted">{{ __('admin.reports.sales.subtitle') }}</p>
        </div>
    </div>

    @include('admin.reports._filters', [
        'action' => route('reports.sales'),
        'showSector' => true,
        'showUnit' => true,
        'showProduct' => true,
        'showItemType' => false,
    ])

    <section class="card">
        <dl class="detail-grid">
            <div>
                <dt>{{ __('admin.reports.sales.completed_count') }}</dt>
                <dd>{{ $totals['completed_count'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.sales.cancelled_count') }}</dt>
                <dd>{{ $totals['cancelled_count'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.sales.fields.total') }}</dt>
                <dd><strong>{{ $totals['total'] }}</strong></dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.sales.fields.returns_total') }}</dt>
                <dd>{{ $totals['returns_total'] }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.reports.sales.fields.current_due') }}</dt>
                <dd>{{ $totals['current_due'] }}</dd>
            </div>
        </dl>
    </section>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.reports.sales.fields.invoice_no') }}</th>
                    <th>{{ __('admin.reports.sales.fields.sold_on') }}</th>
                    <th>{{ __('admin.reports.sales.fields.customer') }}</th>
                    <th>{{ __('admin.reports.sales.fields.status') }}</th>
                    <th>{{ __('admin.reports.sales.fields.subtotal') }}</th>
                    <th>{{ __('admin.reports.sales.fields.discount_total') }}</th>
                    <th>{{ __('admin.reports.sales.fields.total') }}</th>
                    <th>{{ __('admin.reports.sales.fields.returns_total') }}</th>
                    <th>{{ __('admin.reports.sales.fields.current_due') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td data-label="{{ __('admin.reports.sales.fields.invoice_no') }}">
                            @can('sales.view')
                                <a href="{{ route('sales.show', $row['id']) }}">{{ $row['invoice_no'] }}</a>
                            @else
                                {{ $row['invoice_no'] }}
                            @endcan
                        </td>
                        <td data-label="{{ __('admin.reports.sales.fields.sold_on') }}">
                            {{ $row['sold_on'] ? \Carbon\CarbonImmutable::parse($row['sold_on'])->format('d/m/Y') : '—' }}
                        </td>
                        <td data-label="{{ __('admin.reports.sales.fields.customer') }}">
                            {{ $row['customer_name'] ?? __('admin.sales.walk_in') }}
                        </td>
                        <td data-label="{{ __('admin.reports.sales.fields.status') }}">
                            <span class="badge {{ $row['status'] === 'completed' ? 'badge-success' : 'badge-muted' }}">
                                {{ $row['status_label'] }}
                            </span>
                        </td>
                        <td data-label="{{ __('admin.reports.sales.fields.subtotal') }}">{{ $row['subtotal'] }}</td>
                        <td data-label="{{ __('admin.reports.sales.fields.discount_total') }}">{{ $row['discount_total'] }}</td>
                        <td data-label="{{ __('admin.reports.sales.fields.total') }}">{{ $row['total'] }}</td>
                        <td data-label="{{ __('admin.reports.sales.fields.returns_total') }}">{{ $row['returns_total'] }}</td>
                        <td data-label="{{ __('admin.reports.sales.fields.current_due') }}">
                            {{ $row['current_due'] ?? '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="empty-cell">{{ __('admin.reports.sales.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($report['rows'] !== [])
                <tfoot>
                    <tr>
                        <th colspan="4">{{ __('admin.reports.sales.totals') }}</th>
                        <td>{{ $totals['subtotal'] }}</td>
                        <td>{{ $totals['discount_total'] }}</td>
                        <td>{{ $totals['total'] }}</td>
                        <td>{{ $totals['returns_total'] }}</td>
                        <td>{{ $totals['current_due'] }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endsection
