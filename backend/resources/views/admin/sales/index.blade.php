@extends('layouts.app')

@section('title', __('admin.sales.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.sales.title') }}</h1>
            <p class="muted">{{ __('admin.sales.hint') }}</p>
        </div>
        @if ($canCreate)
            <a href="{{ route('sales.create') }}" class="btn btn-primary">{{ __('admin.sales.new') }}</a>
        @endif
    </div>

    <form method="GET" action="{{ route('sales.index') }}" class="filter-bar" role="search">
        <label class="sr-only" for="sale-search">{{ __('admin.common.search') }}</label>
        <input
            id="sale-search"
            type="search"
            name="q"
            value="{{ $search }}"
            class="input"
            maxlength="100"
            placeholder="{{ __('admin.sales.search_hint') }}"
        >
        <button type="submit" class="btn btn-secondary">{{ __('admin.common.search') }}</button>
        @if ($search !== '')
            <a href="{{ route('sales.index') }}" class="btn btn-secondary">{{ __('admin.common.reset') }}</a>
        @endif
    </form>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.sales.fields.invoice_no') }}</th>
                    <th>{{ __('admin.sales.fields.sold_on') }}</th>
                    <th>{{ __('admin.sales.fields.customer') }}</th>
                    <th>{{ __('admin.sales.fields.total') }}</th>
                    <th>{{ __('admin.sales.fields.paid_total') }}</th>
                    <th>{{ __('admin.sales.fields.due_amount') }}</th>
                    <th>{{ __('admin.sales.fields.status') }}</th>
                    <th>{{ __('admin.common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr>
                        <td data-label="{{ __('admin.sales.fields.invoice_no') }}">{{ $sale->invoice_no }}</td>
                        <td data-label="{{ __('admin.sales.fields.sold_on') }}">{{ $sale->sold_on?->format('d/m/Y') }}</td>
                        <td data-label="{{ __('admin.sales.fields.customer') }}">
                            {{ $sale->customer?->name ?? __('admin.sales.walk_in') }}
                        </td>
                        <td data-label="{{ __('admin.sales.fields.total') }}">{{ $sale->total }}</td>
                        <td data-label="{{ __('admin.sales.fields.paid_total') }}">{{ $sale->paid_total }}</td>
                        <td data-label="{{ __('admin.sales.fields.due_amount') }}">{{ $sale->due_amount }}</td>
                        <td data-label="{{ __('admin.sales.fields.status') }}">
                            <span class="badge {{ $sale->isCancelled() ? 'badge-muted' : 'badge-success' }}">
                                {{ $sale->status->label() }}
                            </span>
                        </td>
                        <td data-label="{{ __('admin.common.actions') }}" class="row-actions">
                            <a href="{{ route('sales.show', $sale) }}" class="btn btn-secondary btn-sm">
                                {{ __('admin.common.view') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-cell">{{ __('admin.sales.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $sales])
@endsection
