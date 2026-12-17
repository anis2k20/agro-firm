@extends('layouts.app')

@section('title', __('admin.vouchers.detail_title', ['code' => $voucher->code]))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.vouchers.detail_title', ['code' => $voucher->code]) }}</h1>
            <p class="muted">
                <span class="badge {{ $voucher->isActive() ? 'badge-success' : 'badge-muted' }}">
                    {{ $voucher->status->label() }}
                </span>
            </p>
        </div>
        <div class="form-actions">
            <a href="{{ route('vouchers.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
        </div>
    </div>

    <section class="card">
        <h2>{{ __('admin.vouchers.sections.summary') }}</h2>
        <dl class="detail-grid">
            <div>
                <dt>{{ __('admin.vouchers.fields.code') }}</dt>
                <dd><strong>{{ $voucher->code }}</strong></dd>
            </div>
            <div>
                <dt>{{ __('admin.vouchers.fields.customer') }}</dt>
                <dd>
                    @can('customers.view')
                        <a href="{{ route('customers.show', $voucher->customer_id) }}">{{ $voucher->customer?->name ?? '—' }}</a>
                    @else
                        {{ $voucher->customer?->name ?? '—' }}
                    @endcan
                </dd>
            </div>
            <div>
                <dt>{{ __('admin.vouchers.fields.amount') }}</dt>
                <dd>{{ $voucher->amount }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.vouchers.fields.balance') }}</dt>
                <dd><strong>{{ $balance }}</strong></dd>
            </div>
            <div>
                <dt>{{ __('admin.vouchers.fields.issued_on') }}</dt>
                <dd>{{ $voucher->issued_on?->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.vouchers.fields.expires_on') }}</dt>
                <dd>{{ $voucher->expires_on?->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.vouchers.fields.source') }}</dt>
                <dd>{{ $voucher->source->label() }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.vouchers.fields.created_by') }}</dt>
                <dd>{{ $voucher->creator?->name ?? '—' }}</dd>
            </div>
            @if ($voucher->saleReturn)
                <div class="detail-full">
                    <dt>{{ __('admin.vouchers.fields.sale_return') }}</dt>
                    <dd>
                        @can('sales.view')
                            <a href="{{ route('sales.show', $voucher->saleReturn->sale_id) }}">{{ $voucher->saleReturn->return_no }}</a>
                        @else
                            {{ $voucher->saleReturn->return_no }}
                        @endcan
                    </dd>
                </div>
            @endif
            <div class="detail-full">
                <dt>{{ __('admin.vouchers.fields.notes') }}</dt>
                <dd>{{ $voucher->notes ?: '—' }}</dd>
            </div>
        </dl>
    </section>

    <section class="card table-wrap">
        <h2>{{ __('admin.vouchers.sections.redemptions') }}</h2>
        @if ($voucher->redemptions->isEmpty())
            <p class="muted">{{ __('admin.vouchers.fields.not_redeemed') }}</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.vouchers.fields.sale') }}</th>
                        <th>{{ __('admin.vouchers.fields.redeemed_amount') }}</th>
                        <th>{{ __('admin.vouchers.fields.redeemed_on') }}</th>
                        <th>{{ __('admin.vouchers.fields.reversed_at') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($voucher->redemptions as $redemption)
                        <tr>
                            <td data-label="{{ __('admin.vouchers.fields.sale') }}">
                                @can('sales.view')
                                    <a href="{{ route('sales.show', $redemption->sale_id) }}">{{ $redemption->sale?->invoice_no ?? '—' }}</a>
                                @else
                                    {{ $redemption->sale?->invoice_no ?? '—' }}
                                @endcan
                            </td>
                            <td data-label="{{ __('admin.vouchers.fields.redeemed_amount') }}">{{ $redemption->amount }}</td>
                            <td data-label="{{ __('admin.vouchers.fields.redeemed_on') }}">{{ $redemption->payment?->paid_on?->format('d/m/Y') ?? '—' }}</td>
                            <td data-label="{{ __('admin.vouchers.fields.reversed_at') }}">
                                {{ $redemption->reversed_at?->format('d/m/Y H:i') ?? '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @if ($canCancel)
        <section class="card">
            <h2>{{ __('admin.vouchers.fields.cancel_action') }}</h2>
            <p class="field-hint">{{ __('admin.vouchers.fields.cancel_hint') }}</p>
            <form
                method="POST"
                action="{{ route('vouchers.cancel', $voucher) }}"
                class="inline-form"
                data-confirm="{{ __('admin.vouchers.fields.cancel_hint') }}"
            >
                @csrf
                <button type="submit" class="btn btn-danger btn-sm">
                    {{ __('admin.vouchers.fields.cancel_action') }}
                </button>
            </form>
        </section>
    @endif
@endsection
