@extends('layouts.app')

@section('title', __('admin.purchases.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.purchases.title') }}</h1>
        </div>
        @if ($canCreate)
            <a href="{{ route('purchases.create') }}" class="btn btn-primary">
                {{ __('admin.purchases.new') }}
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route('purchases.index') }}" class="filter-bar" role="search">
        <label class="sr-only" for="purchase-search">{{ __('admin.purchases.filters.search') }}</label>
        <input
            id="purchase-search"
            type="search"
            name="q"
            value="{{ $search }}"
            class="input"
            placeholder="{{ __('admin.purchases.filters.search') }}"
            maxlength="30"
        >
        <button type="submit" class="btn btn-secondary">{{ __('admin.common.search') }}</button>
        @if ($search !== '')
            <a href="{{ route('purchases.index') }}" class="btn btn-secondary">{{ __('admin.common.reset') }}</a>
        @endif
    </form>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.purchases.fields.purchase_no') }}</th>
                    <th>{{ __('admin.purchases.fields.supplier') }}</th>
                    <th>{{ __('admin.purchases.fields.purchased_on') }}</th>
                    <th>{{ __('admin.purchases.fields.item') }}</th>
                    <th>{{ __('admin.purchases.fields.total') }}</th>
                    <th>{{ __('admin.purchases.fields.paid_amount') }}</th>
                    <th>{{ __('admin.purchases.fields.status') }}</th>
                    <th>{{ __('admin.common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($purchases as $purchase)
                    <tr class="{{ $purchase->isVoided() ? 'row-voided' : '' }}">
                        <td data-label="{{ __('admin.purchases.fields.purchase_no') }}">
                            <a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->purchase_no }}</a>
                        </td>
                        <td data-label="{{ __('admin.purchases.fields.supplier') }}">
                            {{ $purchase->supplier?->name ?? '—' }}
                        </td>
                        <td data-label="{{ __('admin.purchases.fields.purchased_on') }}">
                            {{ $purchase->purchased_on?->format('d/m/Y') }}
                        </td>
                        <td data-label="{{ __('admin.purchases.fields.item') }}">
                            {{ $purchase->items_count }}
                        </td>
                        <td data-label="{{ __('admin.purchases.fields.total') }}">{{ $purchase->total }}</td>
                        <td data-label="{{ __('admin.purchases.fields.paid_amount') }}">{{ $purchase->paid_amount }}</td>
                        <td data-label="{{ __('admin.purchases.fields.status') }}">
                            @if ($purchase->isVoided())
                                <span class="badge badge-muted">{{ __('admin.purchases.fields.voided') }}</span>
                            @else
                                <span class="badge badge-success">{{ __('admin.common.active') }}</span>
                            @endif
                        </td>
                        <td data-label="{{ __('admin.common.actions') }}" class="row-actions">
                            <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-secondary btn-sm">
                                {{ __('admin.common.view') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-cell">{{ __('admin.common.no_records') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $purchases])
@endsection
