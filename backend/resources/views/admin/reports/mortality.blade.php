@extends('layouts.app')

@section('title', __('admin.reports.mortality.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.reports.mortality.title') }}</h1>
            <p class="muted">{{ __('admin.reports.mortality.subtitle') }}</p>
        </div>
    </div>

    @include('admin.reports._filters', [
        'action' => route('reports.mortality'),
        'showSector' => true,
        'showUnit' => true,
        'showProduct' => false,
        'showItemType' => false,
    ])

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.reports.mortality.fields.unit') }}</th>
                    <th>{{ __('admin.reports.mortality.fields.sector') }}</th>
                    <th>{{ __('admin.reports.mortality.fields.status') }}</th>
                    <th>{{ __('admin.reports.mortality.fields.initial') }}</th>
                    <th>{{ __('admin.reports.mortality.fields.purchased') }}</th>
                    <th>{{ __('admin.reports.mortality.fields.born') }}</th>
                    <th>{{ __('admin.reports.mortality.fields.deaths') }}</th>
                    <th>{{ __('admin.reports.mortality.fields.denominator') }}</th>
                    <th>{{ __('admin.reports.mortality.fields.rate') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['rows'] as $row)
                    <tr>
                        <td data-label="{{ __('admin.reports.mortality.fields.unit') }}">{{ $row['code'] }}</td>
                        <td data-label="{{ __('admin.reports.mortality.fields.sector') }}">{{ $row['sector_label'] }}</td>
                        <td data-label="{{ __('admin.reports.mortality.fields.status') }}">{{ $row['status_label'] }}</td>
                        <td data-label="{{ __('admin.reports.mortality.fields.initial') }}">{{ $row['initial'] }}</td>
                        <td data-label="{{ __('admin.reports.mortality.fields.purchased') }}">{{ $row['purchased'] }}</td>
                        <td data-label="{{ __('admin.reports.mortality.fields.born') }}">{{ $row['born'] }}</td>
                        <td data-label="{{ __('admin.reports.mortality.fields.deaths') }}">{{ $row['deaths'] }}</td>
                        <td data-label="{{ __('admin.reports.mortality.fields.denominator') }}">{{ $row['denominator'] }}</td>
                        <td data-label="{{ __('admin.reports.mortality.fields.rate') }}">
                            {{ $row['rate'] !== null ? $row['rate'].'%' : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="empty-cell">{{ __('admin.reports.mortality.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($report['rows'] !== [])
                <tfoot>
                    <tr>
                        <th colspan="3">{{ __('admin.reports.common.total') }}</th>
                        <td>{{ $report['totals']['initial'] }}</td>
                        <td>{{ $report['totals']['purchased'] }}</td>
                        <td>{{ $report['totals']['born'] }}</td>
                        <td>{{ $report['totals']['deaths'] }}</td>
                        <td>{{ $report['totals']['denominator'] }}</td>
                        <td>{{ $report['totals']['rate'] !== null ? $report['totals']['rate'].'%' : '—' }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endsection
