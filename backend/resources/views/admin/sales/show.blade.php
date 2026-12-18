@extends('layouts.app')

@section('title', __('admin.sales.detail_title', ['no' => $sale->invoice_no]))

@section('content')
    @php
        $locale = app()->getLocale();
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.sales.detail_title', ['no' => $sale->invoice_no]) }}</h1>
            <p class="muted">
                {{ $sale->sold_on?->format('d/m/Y') }}
                —
                {{ $sale->customer?->name ?? __('admin.sales.walk_in') }}
                <span class="badge {{ $sale->isCancelled() ? 'badge-muted' : 'badge-success' }}">
                    {{ $sale->status->label() }}
                </span>
                @if ($sale->withdrawal_overridden)
                    <span class="badge badge-warning">{{ __('admin.sales.withdrawal_overridden') }}</span>
                @endif
            </p>
        </div>
        <div class="form-actions">
            @if ($canReturn && ! $sale->isCancelled())
                <a href="{{ route('sales.returns.create', $sale) }}" class="btn btn-primary">
                    {{ __('admin.sales.return_action') }}
                </a>
            @endif
            @if ($canPrint)
                <a href="{{ route('sales.print', ['sale' => $sale, 'format' => 'a4']) }}" class="btn btn-secondary" target="_blank" rel="noopener">
                    {{ __('admin.sales.print_a4') }}
                </a>
                <a href="{{ route('sales.print', ['sale' => $sale, 'format' => 'thermal']) }}" class="btn btn-secondary" target="_blank" rel="noopener">
                    {{ __('admin.sales.print_thermal') }}
                </a>
                <a href="{{ route('sales.receipt.pdf', ['sale' => $sale, 'format' => 'a4']) }}" class="btn btn-secondary">
                    {{ __('admin.sales.download_pdf_a4') }}
                </a>
                <a href="{{ route('sales.receipt.pdf', ['sale' => $sale, 'format' => 'thermal']) }}" class="btn btn-secondary">
                    {{ __('admin.sales.download_pdf_thermal') }}
                </a>
            @endif
            <a href="{{ route('sales.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
        </div>
    </div>

    <section class="card">
        <h2>{{ __('admin.sales.sections.header') }}</h2>
        <dl class="detail-grid">
            <div>
                <dt>{{ __('admin.sales.fields.invoice_no') }}</dt>
                <dd>{{ $sale->invoice_no }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.sales.fields.customer') }}</dt>
                <dd>{{ $sale->customer?->name ?? __('admin.sales.walk_in') }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.sales.fields.phone') }}</dt>
                <dd>{{ $sale->customer?->phone ?? '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.sales.fields.sold_on') }}</dt>
                <dd>{{ $sale->sold_on?->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.sales.fields.created_by') }}</dt>
                <dd>{{ $sale->creator?->name ?? '—' }}</dd>
            </div>
            @if ($sale->isCancelled())
                <div>
                    <dt>{{ __('admin.sales.fields.cancelled_at') }}</dt>
                    <dd>{{ $sale->cancelled_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                </div>
                <div class="detail-full">
                    <dt>{{ __('admin.sales.fields.cancel_reason') }}</dt>
                    <dd>{{ $sale->cancel_reason ?: '—' }}</dd>
                </div>
            @endif
            <div class="detail-full">
                <dt>{{ __('admin.sales.fields.notes') }}</dt>
                <dd>{{ $sale->notes ?: '—' }}</dd>
            </div>
        </dl>
    </section>

    <section class="card table-wrap">
        <h2>{{ __('admin.sales.sections.items') }}</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.sales.fields.line') }}</th>
                    <th>{{ __('admin.sales.fields.product') }}</th>
                    <th>{{ __('admin.sales.fields.quantity') }}</th>
                    <th>{{ __('admin.sales.fields.unit_price') }}</th>
                    <th>{{ __('admin.sales.fields.line_discount') }}</th>
                    <th>{{ __('admin.sales.fields.line_total') }}</th>
                    <th>{{ __('admin.sales.fields.net_total') }}</th>
                    <th>{{ __('admin.sales.fields.allocations') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->items as $line)
                    @php
                        $productName = $line->product
                            ? ($locale === 'bn' ? $line->product->name_bn : $line->product->name_en)
                            : '—';
                    @endphp
                    <tr>
                        <td data-label="{{ __('admin.sales.fields.line') }}">{{ $loop->iteration }}</td>
                        <td data-label="{{ __('admin.sales.fields.product') }}">
                            {{ $productName }}
                            @if ($line->product)
                                <div class="muted">{{ $line->product->base_unit->label() }}</div>
                            @endif
                        </td>
                        <td data-label="{{ __('admin.sales.fields.quantity') }}">
                            {{ $line->entered_qty }} {{ $line->entered_unit }}
                            <div class="muted">{{ $line->base_qty }} {{ $line->product?->base_unit?->label() }}</div>
                        </td>
                        <td data-label="{{ __('admin.sales.fields.unit_price') }}">{{ $line->unit_price }}</td>
                        <td data-label="{{ __('admin.sales.fields.line_discount') }}">
                            @if ($line->line_discount_type->value === 'none')
                                —
                            @else
                                {{ $line->line_discount_value }}
                                <div class="muted">{{ $line->line_discount_type->label() }}</div>
                            @endif
                        </td>
                        <td data-label="{{ __('admin.sales.fields.line_total') }}">{{ $line->line_total }}</td>
                        <td data-label="{{ __('admin.sales.fields.net_total') }}">{{ $line->net_total }}</td>
                        <td data-label="{{ __('admin.sales.fields.allocations') }}">
                            @forelse ($line->allocations as $allocation)
                                <div>
                                    {{ $allocation->quantity }}
                                    —
                                    {{ $allocation->livestockUnit?->code ?? '—' }}
                                    <span class="muted">({{ $allocation->revenue }})</span>
                                </div>
                            @empty
                                —
                            @endforelse
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="card">
        <h2>{{ __('admin.sales.sections.totals') }}</h2>
        <dl class="detail-grid">
            <div>
                <dt>{{ __('admin.sales.fields.subtotal') }}</dt>
                <dd>{{ $sale->subtotal }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.sales.fields.discount_total') }}</dt>
                <dd>
                    {{ $sale->discount_total }}
                    @if ($sale->discount_type->value !== 'none')
                        <div class="muted">
                            {{ $sale->discount_type->label() }} {{ $sale->discount_value }}
                        </div>
                    @endif
                </dd>
            </div>
            <div>
                <dt>{{ __('admin.sales.fields.total') }}</dt>
                <dd><strong>{{ $sale->total }}</strong></dd>
            </div>
            <div>
                <dt>{{ __('admin.sales.fields.paid_total') }}</dt>
                <dd>{{ $sale->paid_total }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.sales.fields.due_amount') }}</dt>
                <dd>{{ $sale->due_amount }}</dd>
            </div>
        </dl>
    </section>

    <section class="card table-wrap">
        <h2>{{ __('admin.sales.sections.payments') }}</h2>
        @if ($sale->payments->isEmpty())
            <p class="muted">{{ __('admin.sales.no_payments') }}</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.sales.fields.payment_method') }}</th>
                        <th>{{ __('admin.sales.fields.payment_amount') }}</th>
                        <th>{{ __('admin.sales.fields.paid_on') }}</th>
                        <th>{{ __('admin.sales.fields.reference') }}</th>
                        <th>{{ __('admin.sales.fields.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->payments as $payment)
                        <tr class="{{ $payment->isReversed() ? 'row-voided' : '' }}">
                            <td data-label="{{ __('admin.sales.fields.payment_method') }}">{{ $payment->method->label() }}</td>
                            <td data-label="{{ __('admin.sales.fields.payment_amount') }}">{{ $payment->amount }}</td>
                            <td data-label="{{ __('admin.sales.fields.paid_on') }}">{{ $payment->paid_on?->format('d/m/Y') }}</td>
                            <td data-label="{{ __('admin.sales.fields.reference') }}">
                                @if ($payment->voucherRedemption?->voucher)
                                    @can('vouchers.view')
                                        <a href="{{ route('vouchers.show', $payment->voucherRedemption->voucher) }}">
                                            {{ $payment->voucherRedemption->voucher->code }}
                                        </a>
                                    @else
                                        {{ $payment->voucherRedemption->voucher->code }}
                                    @endcan
                                @else
                                    {{ $payment->reference ?: '—' }}
                                @endif
                            </td>
                            <td data-label="{{ __('admin.sales.fields.status') }}">
                                @if ($payment->isReversed())
                                    <span class="badge badge-muted">{{ __('admin.sales.fields.reversed') }}</span>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="card table-wrap">
        <h2>{{ __('admin.sales.sections.returns') }}</h2>
        @if ($sale->returns->isEmpty())
            <p class="muted">{{ __('admin.common.no_records') }}</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.sales.fields.return_no') }}</th>
                        <th>{{ __('admin.sales.fields.returned_on') }}</th>
                        <th>{{ __('admin.sales.fields.refund_method') }}</th>
                        <th>{{ __('admin.sales.fields.return_total') }}</th>
                        <th>{{ __('admin.sales.fields.reason') }}</th>
                        <th>{{ __('admin.sales.fields.voucher') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->returns as $saleReturn)
                        <tr>
                            <td data-label="{{ __('admin.sales.fields.return_no') }}">{{ $saleReturn->return_no }}</td>
                            <td data-label="{{ __('admin.sales.fields.returned_on') }}">{{ $saleReturn->returned_on?->format('d/m/Y') }}</td>
                            <td data-label="{{ __('admin.sales.fields.refund_method') }}">{{ $saleReturn->refund_method->label() }}</td>
                            <td data-label="{{ __('admin.sales.fields.return_total') }}">{{ $saleReturn->total }}</td>
                            <td data-label="{{ __('admin.sales.fields.reason') }}">{{ $saleReturn->reason }}</td>
                            <td data-label="{{ __('admin.sales.fields.voucher') }}">
                                @if ($saleReturn->voucher)
                                    @can('vouchers.view')
                                        <a href="{{ route('vouchers.show', $saleReturn->voucher) }}">{{ $saleReturn->voucher->code }}</a>
                                    @else
                                        {{ $saleReturn->voucher->code }}
                                    @endcan
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @if ($canCancel && ! $sale->isCancelled())
        <section class="card">
            <h2>{{ __('admin.sales.sections.cancel') }}</h2>
            <form
                method="POST"
                action="{{ route('sales.cancel', $sale) }}"
                class="inline-form"
                data-confirm="{{ __('admin.sales.cancel_confirm') }}"
            >
                @csrf
                <label class="sr-only" for="cancel_reason">{{ __('admin.sales.fields.cancel_reason') }}</label>
                <input
                    id="cancel_reason"
                    type="text"
                    name="cancel_reason"
                    value="{{ old('cancel_reason') }}"
                    class="input input-sm"
                    maxlength="200"
                    required
                    placeholder="{{ __('admin.sales.fields.cancel_reason') }}"
                >
                @include('partials.errors', ['name' => 'cancel_reason'])
                <button type="submit" class="btn btn-danger btn-sm">
                    {{ __('admin.sales.cancel_action') }}
                </button>
            </form>
        </section>
    @endif
@endsection
