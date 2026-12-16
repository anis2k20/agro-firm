@extends('layouts.app')

@section('title', __('admin.stock.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.stock.title') }}</h1>
            <p class="muted">{{ __('admin.purchases.create_hint') }}</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.stock.fields.item') }}</th>
                    <th>{{ __('admin.stock.fields.type') }}</th>
                    <th>{{ __('admin.stock.fields.unit') }}</th>
                    <th>{{ __('admin.stock.fields.quantity') }}</th>
                    @if ($canSeeCosts)
                        <th>{{ __('admin.stock.fields.average_cost') }}</th>
                    @endif
                    <th>{{ __('admin.stock.fields.reorder_level') }}</th>
                    <th>{{ __('admin.stock.fields.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    @php
                        $snapshot = $snapshots[$item->getKey()] ?? [
                            'quantity' => '0.000',
                            'average_cost' => '0.0000',
                            'is_low' => true,
                        ];
                        $itemName = app()->getLocale() === 'bn' ? $item->name_bn : $item->name_en;
                    @endphp
                    <tr>
                        <td data-label="{{ __('admin.stock.fields.item') }}">{{ $itemName }}</td>
                        <td data-label="{{ __('admin.stock.fields.type') }}">{{ $item->type->label() }}</td>
                        <td data-label="{{ __('admin.stock.fields.unit') }}">{{ $item->unit->label() }}</td>
                        <td data-label="{{ __('admin.stock.fields.quantity') }}">{{ $snapshot['quantity'] }}</td>
                        @if ($canSeeCosts)
                            <td data-label="{{ __('admin.stock.fields.average_cost') }}">
                                {{ $snapshot['average_cost'] }}
                            </td>
                        @endif
                        <td data-label="{{ __('admin.stock.fields.reorder_level') }}">{{ $item->reorder_level }}</td>
                        <td data-label="{{ __('admin.stock.fields.status') }}">
                            @if ($snapshot['is_low'])
                                <span class="badge badge-warning">{{ __('admin.stock.low_stock') }}</span>
                            @else
                                <span class="badge badge-success">{{ __('admin.stock.in_stock') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canSeeCosts ? 7 : 6 }}" class="empty-cell">
                            {{ __('admin.stock.empty') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $items])
@endsection
