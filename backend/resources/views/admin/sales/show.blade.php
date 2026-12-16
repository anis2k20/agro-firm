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
            @if ($canPrint)
                <a href="{{ route('sales.print', ['sale' => $sale, 'format' => 'a4']) }}" class="btn btn-secondary" target="_blank" rel="noopener">
                    {{ __('admin.sales.print_a4') }}
                </a>
                <a href="{{ route('sales.print', ['sale' => $sale, 'format' => 'thermal']) }}" class="btn btn-secondary" target="_blank" rel="noopener">
                    {{ __('admin.sales.print_thermal') }}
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
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->payments as $payment)
                        <tr>
                            <td data-label="{{ __('admin.sales.fields.payment_method') }}">{{ $payment->method->label() }}</td>
                            <td data-label="{{ __('admin.sales.fields.payment_amount') }}">{{ $payment->amount }}</td>
                            <td data-label="{{ __('admin.sales.fields.paid_on') }}">{{ $payment->paid_on?->format('d/m/Y') }}</td>
                            <td data-label="{{ __('admin.sales.fields.reference') }}">{{ $payment->reference ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
