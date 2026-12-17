@extends('layouts.app')

@section('title', __('admin.reports.usage.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.reports.usage.title') }}</h1>
            <p class="muted">{{ __('admin.reports.usage.subtitle') }}</p>
        </div>
    </div>

    @include('admin.reports._filters', [
        'action' => route('reports.usage'),
        'showSector' => true,
        'showUnit' => true,
        'showProduct' => false,
        'showItemType' => true,
    ])

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.reports.usage.fields.item') }}</th>
                    <th>{{ __('admin.reports.usage.fields.type') }}</th>
                    <th>{{ __('admin.reports.usage.fields.unit') }}</th>
                    <th>{{ __('admin.reports.usage.fields.quantity') }}</th>
                    @if ($report['include_costs'])
                        <th>{{ __('admin.reports.usage.fields.total_cost') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td data-label="{{ __('admin.reports.usage.fields.item') }}">{{ $row['name'] }}</td>
                        <td data-label="{{ __('admin.reports.usage.fields.type') }}">{{ $row['type_label'] }}</td>
                        <td data-label="{{ __('admin.reports.usage.fields.unit') }}">{{ $row['unit_label'] }}</td>
                        <td data-label="{{ __('admin.reports.usage.fields.quantity') }}">{{ $row['quantity'] }}</td>
                        @if ($report['include_costs'])
                            <td data-label="{{ __('admin.reports.usage.fields.total_cost') }}">{{ $row['total_cost'] }}</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $report['include_costs'] ? 5 : 4 }}" class="empty-cell">
                            {{ __('admin.reports.usage.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if ($report['rows'] !== [])
                <tfoot>
                    <tr>
                        <th colspan="3">{{ __('admin.reports.common.total') }}</th>
                        <td>{{ $report['totals']['quantity'] }}</td>
                        @if ($report['include_costs'])
                            <td>{{ $report['totals']['total_cost'] }}</td>
                        @endif
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endsection
