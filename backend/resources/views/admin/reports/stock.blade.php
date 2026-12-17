@extends('layouts.app')

@section('title', __('admin.reports.stock.title'))

@section('content')
    @php
        $items = $report['items'];
        $lots = $report['product_lots'];
        $itemColspan = $report['include_costs'] ? 6 : 5;
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.reports.stock.title') }}</h1>
            <p class="muted">{{ __('admin.reports.stock.subtitle') }}</p>
        </div>
    </div>

    @include('admin.reports._filters', [
        'action' => route('reports.stock'),
        'showDates' => false,
        'showSector' => true,
        'showUnit' => true,
        'showProduct' => true,
        'showItemType' => true,
    ])

    <section class="card table-wrap">
        <h2>{{ __('admin.reports.stock.items_title') }}</h2>
        <p class="muted">
            {{ __('admin.reports.stock.low_stock_count') }}: {{ $report['low_stock_count'] }}
        </p>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.reports.stock.fields.item') }}</th>
                    <th>{{ __('admin.reports.stock.fields.type') }}</th>
                    <th>{{ __('admin.reports.stock.fields.unit') }}</th>
                    <th>{{ __('admin.reports.stock.fields.quantity') }}</th>
                    @if ($report['include_costs'])
                        <th>{{ __('admin.reports.stock.fields.average_cost') }}</th>
                    @endif
                    <th>{{ __('admin.reports.stock.fields.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td data-label="{{ __('admin.reports.stock.fields.item') }}">{{ $item['name'] }}</td>
                        <td data-label="{{ __('admin.reports.stock.fields.type') }}">{{ $item['type_label'] }}</td>
                        <td data-label="{{ __('admin.reports.stock.fields.unit') }}">{{ $item['unit_label'] }}</td>
                        <td data-label="{{ __('admin.reports.stock.fields.quantity') }}">{{ $item['quantity'] }}</td>
                        @if ($report['include_costs'])
                            <td data-label="{{ __('admin.reports.stock.fields.average_cost') }}">
                                {{ $item['average_cost'] }}
                            </td>
                        @endif
                        <td data-label="{{ __('admin.reports.stock.fields.status') }}">
                            @if ($item['is_low'])
                                <span class="badge badge-warning">{{ __('admin.reports.stock.low') }}</span>
                            @else
                                <span class="badge badge-success">{{ __('admin.reports.stock.ok') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $itemColspan }}" class="empty-cell">{{ __('admin.reports.stock.empty_items') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="card table-wrap">
        <h2>{{ __('admin.reports.stock.lots_title') }}</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.reports.stock.fields.product') }}</th>
                    <th>{{ __('admin.reports.stock.fields.kind') }}</th>
                    <th>{{ __('admin.reports.stock.fields.unit') }}</th>
                    <th>{{ __('admin.reports.stock.fields.lot_remaining') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lots as $lot)
                    <tr>
                        <td data-label="{{ __('admin.reports.stock.fields.product') }}">{{ $lot['name'] }}</td>
                        <td data-label="{{ __('admin.reports.stock.fields.kind') }}">{{ $lot['kind_label'] }}</td>
                        <td data-label="{{ __('admin.reports.stock.fields.unit') }}">{{ $lot['unit_label'] }}</td>
                        <td data-label="{{ __('admin.reports.stock.fields.lot_remaining') }}">{{ $lot['quantity_remaining'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty-cell">{{ __('admin.reports.stock.empty_lots') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
