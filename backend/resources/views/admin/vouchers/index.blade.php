@extends('layouts.app')

@section('title', __('admin.vouchers.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.vouchers.title') }}</h1>
            <p class="muted">{{ __('admin.vouchers.hint') }}</p>
        </div>
        @if ($canIssue)
            <a href="{{ route('vouchers.create') }}" class="btn btn-primary">{{ __('admin.vouchers.new') }}</a>
        @endif
    </div>

    <form method="GET" action="{{ route('vouchers.index') }}" class="filter-bar" role="search">
        <label class="sr-only" for="voucher-search">{{ __('admin.common.search') }}</label>
        <input
            id="voucher-search"
            type="search"
            name="q"
            value="{{ $search }}"
            class="input"
            maxlength="100"
            placeholder="{{ __('admin.vouchers.search_hint') }}"
        >
        <label class="sr-only" for="voucher-status">{{ __('admin.vouchers.fields.status') }}</label>
        <select id="voucher-status" name="status" class="input">
            <option value="">{{ __('admin.common.none') }}</option>
            @foreach ($statusOptions as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('admin.common.search') }}</button>
        @if ($search !== '' || $status !== '')
            <a href="{{ route('vouchers.index') }}" class="btn btn-secondary">{{ __('admin.common.reset') }}</a>
        @endif
    </form>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.vouchers.fields.code') }}</th>
                    <th>{{ __('admin.vouchers.fields.customer') }}</th>
                    <th>{{ __('admin.vouchers.fields.amount') }}</th>
                    <th>{{ __('admin.vouchers.fields.balance') }}</th>
                    <th>{{ __('admin.vouchers.fields.issued_on') }}</th>
                    <th>{{ __('admin.vouchers.fields.expires_on') }}</th>
                    <th>{{ __('admin.vouchers.fields.status') }}</th>
                    <th>{{ __('admin.common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vouchers as $voucher)
                    <tr>
                        <td data-label="{{ __('admin.vouchers.fields.code') }}">{{ $voucher->code }}</td>
                        <td data-label="{{ __('admin.vouchers.fields.customer') }}">{{ $voucher->customer?->name ?? '—' }}</td>
                        <td data-label="{{ __('admin.vouchers.fields.amount') }}">{{ $voucher->amount }}</td>
                        <td data-label="{{ __('admin.vouchers.fields.balance') }}">{{ $balances[$voucher->getKey()] ?? '0.00' }}</td>
                        <td data-label="{{ __('admin.vouchers.fields.issued_on') }}">{{ $voucher->issued_on?->format('d/m/Y') }}</td>
                        <td data-label="{{ __('admin.vouchers.fields.expires_on') }}">{{ $voucher->expires_on?->format('d/m/Y') }}</td>
                        <td data-label="{{ __('admin.vouchers.fields.status') }}">
                            <span class="badge {{ $voucher->isActive() ? 'badge-success' : 'badge-muted' }}">
                                {{ $voucher->status->label() }}
                            </span>
                        </td>
                        <td data-label="{{ __('admin.common.actions') }}" class="row-actions">
                            <a href="{{ route('vouchers.show', $voucher) }}" class="btn btn-secondary btn-sm">
                                {{ __('admin.common.view') }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty-cell">{{ __('admin.vouchers.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $vouchers])
@endsection
