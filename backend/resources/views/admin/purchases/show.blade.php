@extends('layouts.app')

@section('title', __('admin.purchases.detail_title', ['no' => $purchase->purchase_no]))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.purchases.detail_title', ['no' => $purchase->purchase_no]) }}</h1>
            @if ($purchase->isVoided())
                <span class="badge badge-muted">{{ __('admin.purchases.fields.voided') }}</span>
            @else
                <span class="badge badge-success">{{ __('admin.common.active') }}</span>
            @endif
        </div>
        <a href="{{ route('purchases.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <section class="card">
        <h2>{{ __('admin.purchases.sections.summary') }}</h2>
        <dl class="detail-grid">
            <div>
                <dt>{{ __('admin.purchases.fields.supplier') }}</dt>
                <dd>{{ $purchase->supplier?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.purchases.fields.purchased_on') }}</dt>
                <dd>{{ $purchase->purchased_on?->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.purchases.fields.total') }}</dt>
                <dd>{{ $purchase->total }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.purchases.fields.paid_amount') }}</dt>
                <dd>{{ $purchase->paid_amount }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.purchases.fields.created_by') }}</dt>
                <dd>{{ $purchase->creator?->name ?? '—' }}</dd>
            </div>
            <div class="detail-full">
                <dt>{{ __('admin.purchases.fields.notes') }}</dt>
                <dd>{{ $purchase->notes ?: '—' }}</dd>
            </div>
            @if ($purchase->isVoided())
                <div>
                    <dt>{{ __('admin.purchases.fields.voided_at') }}</dt>
                    <dd>{{ $purchase->voided_at?->format('d/m/Y H:i') }}</dd>
                </div>
                <div>
                    <dt>{{ __('admin.purchases.fields.voided_by') }}</dt>
                    <dd>{{ $purchase->voider?->name ?? '—' }}</dd>
                </div>
                <div class="detail-full">
                    <dt>{{ __('admin.purchases.fields.void_reason') }}</dt>
                    <dd>{{ $purchase->void_reason }}</dd>
                </div>
            @endif
        </dl>
    </section>

    <section class="card subsection">
        <h2>{{ __('admin.purchases.sections.items') }}</h2>

        @if ($purchase->items->isEmpty())
            <p class="muted">{{ __('admin.purchases.fields.no_items') }}</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.purchases.fields.line') }}</th>
                            <th>{{ __('admin.purchases.fields.item') }}</th>
                            <th>{{ __('admin.purchases.fields.quantity') }}</th>
                            <th>{{ __('admin.purchases.fields.unit_price') }}</th>
                            <th>{{ __('admin.purchases.fields.line_total') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchase->items as $line)
                            @php
                                $itemName = $line->item
                                    ? (app()->getLocale() === 'bn' ? $line->item->name_bn : $line->item->name_en)
                                    : '—';
                            @endphp
                            <tr>
                                <td data-label="{{ __('admin.purchases.fields.line') }}">{{ $loop->iteration }}</td>
                                <td data-label="{{ __('admin.purchases.fields.item') }}">{{ $itemName }}</td>
                                <td data-label="{{ __('admin.purchases.fields.quantity') }}">
                                    {{ $line->quantity }}
                                    {{ $line->item ? $line->item->unit->label() : '' }}
                                </td>
                                <td data-label="{{ __('admin.purchases.fields.unit_price') }}">{{ $line->unit_price }}</td>
                                <td data-label="{{ __('admin.purchases.fields.line_total') }}">{{ $line->line_total }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($canVoid)
        <section class="card subsection">
            <h2>{{ __('admin.purchases.fields.void_action') }}</h2>
            <p class="field-hint">{{ __('admin.purchases.fields.void_hint') }}</p>
            <form
                method="POST"
                action="{{ route('purchases.void', $purchase) }}"
                class="inline-form"
                data-confirm="{{ __('admin.purchases.fields.void_hint') }}"
            >
                @csrf
                <label class="sr-only" for="void_reason">{{ __('admin.purchases.fields.void_reason') }}</label>
                <input
                    id="void_reason"
                    type="text"
                    name="void_reason"
                    class="input input-sm"
                    maxlength="200"
                    required
                    placeholder="{{ __('admin.purchases.fields.void_reason') }}"
                >
                @include('partials.errors', ['name' => 'void_reason'])
                <button type="submit" class="btn btn-danger btn-sm">
                    {{ __('admin.purchases.fields.void_action') }}
                </button>
            </form>
        </section>
    @endif
@endsection
