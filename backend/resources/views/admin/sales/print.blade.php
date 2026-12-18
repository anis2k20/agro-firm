<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $sale->invoice_no }} — {{ $farmName }}</title>
        <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    </head>
    <body class="print-body">
        <div class="print-toolbar no-print">
            <button type="button" class="btn btn-primary" data-print>{{ __('admin.sales.print_action') }}</button>
            <a href="{{ route('sales.receipt.pdf', ['sale' => $sale, 'format' => $format]) }}" class="btn btn-secondary">
                {{ __('admin.sales.download_pdf') }}
            </a>
            <a href="{{ route('sales.show', $sale) }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
        </div>

        <main class="print-document {{ $format === 'thermal' ? 'print-thermal' : 'print-a4' }}">
            <header class="print-header">
                <h1>{{ $farmName }}</h1>
                @if ($farmAddress)
                    <p>{{ $farmAddress }}</p>
                @endif
                @if ($farmPhone)
                    <p>{{ $farmPhone }}</p>
                @endif
                <h2>{{ __('admin.sales.receipt_title') }}</h2>
            </header>

            <dl class="print-meta">
                <div>
                    <dt>{{ __('admin.sales.fields.invoice_no') }}</dt>
                    <dd>{{ $sale->invoice_no }}</dd>
                </div>
                <div>
                    <dt>{{ __('admin.sales.fields.sold_on') }}</dt>
                    <dd>{{ $sale->sold_on?->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt>{{ __('admin.sales.fields.customer') }}</dt>
                    <dd>{{ $sale->customer?->name ?? __('admin.sales.walk_in') }}</dd>
                </div>
                <div>
                    <dt>{{ __('admin.sales.fields.phone') }}</dt>
                    <dd>{{ $sale->customer?->phone ?? '—' }}</dd>
                </div>
            </dl>

            <table class="print-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.sales.fields.product') }}</th>
                        <th>{{ __('admin.sales.fields.quantity') }}</th>
                        <th>{{ __('admin.sales.fields.unit_price') }}</th>
                        <th>{{ __('admin.sales.fields.net_total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $line)
                        <tr>
                            <td>
                                {{ $line->product
                                    ? (app()->getLocale() === 'bn' ? $line->product->name_bn : $line->product->name_en)
                                    : '—' }}
                            </td>
                            <td>{{ $line->entered_qty }} {{ $line->entered_unit }}</td>
                            <td>{{ $line->unit_price }}</td>
                            <td>{{ $line->net_total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <dl class="print-totals">
                <div>
                    <dt>{{ __('admin.sales.fields.subtotal') }}</dt>
                    <dd>{{ $sale->subtotal }}</dd>
                </div>
                <div>
                    <dt>{{ __('admin.sales.fields.discount_total') }}</dt>
                    <dd>{{ $sale->discount_total }}</dd>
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

            @if ($sale->payments->isNotEmpty())
                <section class="print-payments">
                    <h3>{{ __('admin.sales.sections.payments') }}</h3>
                    @foreach ($sale->payments as $payment)
                        <p>
                            {{ $payment->method->label() }}
                            — {{ $payment->amount }}
                            — {{ $payment->paid_on?->format('d/m/Y') }}
                        </p>
                    @endforeach
                </section>
            @endif

            @if ($receiptFooter)
                <footer class="print-footer">{{ $receiptFooter }}</footer>
            @endif
        </main>

        <script src="{{ asset('js/admin.js') }}" defer></script>
    </body>
</html>
