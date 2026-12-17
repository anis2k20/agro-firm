@extends('layouts.app')

@section('title', __('admin.sales.return_title', ['no' => $sale->invoice_no]))

@section('content')
    @php
        $locale = app()->getLocale();
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.sales.return_title', ['no' => $sale->invoice_no]) }}</h1>
            <p class="muted">
                {{ $sale->sold_on?->format('d/m/Y') }}
                —
                {{ $sale->customer?->name ?? __('admin.sales.walk_in') }}
            </p>
        </div>
        <a href="{{ route('sales.show', $sale) }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <form method="POST" action="{{ route('sales.returns.store', $sale) }}" class="form-stack" novalidate>
        @csrf

        <section class="card field-group">
            <h2>{{ __('admin.sales.sections.header') }}</h2>
            <div class="form-grid">
                <div class="field">
                    <label for="return-date">{{ __('admin.sales.fields.returned_on') }}</label>
                    <input
                        id="return-date"
                        type="date"
                        name="returned_on"
                        value="{{ old('returned_on', $today) }}"
                        class="input"
                        max="{{ $today }}"
                        required
                    >
                    @include('partials.errors', ['name' => 'returned_on'])
                </div>
                <div class="field">
                    <label for="return-refund-method">{{ __('admin.sales.fields.refund_method') }}</label>
                    <select id="return-refund-method" name="refund_method" class="input" required>
                        @foreach ($refundMethodOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('refund_method', 'cash') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @include('partials.errors', ['name' => 'refund_method'])
                </div>
                <div class="field field-full">
                    <label for="return-reason">{{ __('admin.sales.fields.reason') }}</label>
                    <textarea id="return-reason" name="reason" class="input" rows="2" maxlength="1000" required>{{ old('reason') }}</textarea>
                    @include('partials.errors', ['name' => 'reason'])
                </div>
            </div>
        </section>

        <section class="card field-group">
            <h2>{{ __('admin.sales.sections.items') }}</h2>
            @include('partials.errors', ['name' => 'items'])

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.sales.fields.product') }}</th>
                            <th>{{ __('admin.sales.fields.quantity') }}</th>
                            <th>{{ __('admin.sales.fields.returnable_qty') }}</th>
                            <th>{{ __('admin.sales.fields.return_qty') }}</th>
                            <th>{{ __('admin.sales.fields.restock') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sale->items as $line)
                            @php
                                $productName = $line->product
                                    ? ($locale === 'bn' ? $line->product->name_bn : $line->product->name_en)
                                    : '—';
                                $itemKey = $line->getKey();
                            @endphp
                            <tr>
                                <td data-label="{{ __('admin.sales.fields.product') }}">
                                    {{ $productName }}
                                    <input type="hidden" name="items[{{ $itemKey }}][sale_item_id]" value="{{ $itemKey }}">
                                </td>
                                <td data-label="{{ __('admin.sales.fields.quantity') }}">
                                    {{ $line->base_qty }} {{ $line->product?->base_unit?->label() }}
                                </td>
                                <td data-label="{{ __('admin.sales.fields.returnable_qty') }}">
                                    {{ $returnableQty[$itemKey] ?? '0.000' }}
                                </td>
                                <td data-label="{{ __('admin.sales.fields.return_qty') }}">
                                    <label class="sr-only" for="return-qty-{{ $itemKey }}">
                                        {{ __('admin.sales.fields.return_qty') }}
                                    </label>
                                    <input
                                        id="return-qty-{{ $itemKey }}"
                                        type="number"
                                        name="items[{{ $itemKey }}][base_qty]"
                                        value="{{ old("items.{$itemKey}.base_qty") }}"
                                        class="input"
                                        min="0.001"
                                        max="{{ $returnableQty[$itemKey] ?? '0.000' }}"
                                        step="0.001"
                                        inputmode="decimal"
                                    >
                                    @include('partials.errors', ['name' => "items.{$itemKey}.base_qty"])
                                </td>
                                <td data-label="{{ __('admin.sales.fields.restock') }}">
                                    <input type="hidden" name="items[{{ $itemKey }}][restock]" value="0">
                                    <label class="checkbox" for="return-restock-{{ $itemKey }}">
                                        <input
                                            id="return-restock-{{ $itemKey }}"
                                            type="checkbox"
                                            name="items[{{ $itemKey }}][restock]"
                                            value="1"
                                            @checked((bool) old("items.{$itemKey}.restock", true))
                                        >
                                        <span>{{ __('admin.sales.fields.restock') }}</span>
                                    </label>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ __('admin.sales.return_record') }}</button>
            <a href="{{ route('sales.show', $sale) }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
@endsection
