@extends('layouts.app')

@section('title', __('admin.customers.show_title', ['name' => $customer->name]))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.customers.show_title', ['name' => $customer->name]) }}</h1>
            <p class="muted">
                {{ $customer->phone ?: '—' }}
                <span class="badge {{ $customer->is_active ? 'badge-success' : 'badge-muted' }}">
                    {{ $customer->is_active ? __('admin.common.active') : __('admin.common.inactive') }}
                </span>
            </p>
        </div>
        <div class="form-actions">
            @can('customers.manage')
                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-secondary">
                    {{ __('admin.common.edit') }}
                </a>
            @endcan
            @if ($canIssueVoucher)
                <a href="{{ route('vouchers.create', ['customer_id' => $customer->getKey()]) }}" class="btn btn-primary">
                    {{ __('admin.vouchers.new') }}
                </a>
            @endif
            <a href="{{ route('customers.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
        </div>
    </div>

    <section class="card">
        <h2>{{ __('admin.customers.title') }}</h2>
        <dl class="detail-grid">
            <div>
                <dt>{{ __('admin.customers.fields.name') }}</dt>
                <dd>{{ $customer->name }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.customers.fields.phone') }}</dt>
                <dd>{{ $customer->phone ?: '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.customers.fields.current_due') }}</dt>
                <dd><strong>{{ $currentDue }}</strong></dd>
            </div>
            <div>
                <dt>{{ __('admin.customers.fields.voucher_balance') }}</dt>
                <dd>{{ $voucherBalance }}</dd>
            </div>
            @if ($canSeeCreditLimit)
                <div>
                    <dt>{{ __('admin.customers.fields.credit_limit') }}</dt>
                    <dd>{{ $customer->credit_limit }}</dd>
                </div>
            @endif
            <div class="detail-full">
                <dt>{{ __('admin.customers.fields.address') }}</dt>
                <dd>{{ $customer->address ?: '—' }}</dd>
            </div>
            <div class="detail-full">
                <dt>{{ __('admin.customers.fields.notes') }}</dt>
                <dd>{{ $customer->notes ?: '—' }}</dd>
            </div>
        </dl>
    </section>

    @if ($canManagePortalAccount)
        <section class="card">
            <h2>{{ __('admin.customers.portal.title') }}</h2>
            @if ($portalAccount)
                <dl class="detail-grid">
                    <div>
                        <dt>{{ __('admin.customers.portal.fields.phone') }}</dt>
                        <dd>{{ $portalAccount->phone }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('admin.customers.portal.fields.is_active') }}</dt>
                        <dd>
                            <span class="badge {{ $portalAccount->is_active ? 'badge-success' : 'badge-muted' }}">
                                {{ $portalAccount->is_active ? __('admin.common.active') : __('admin.common.inactive') }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt>{{ __('admin.customers.portal.fields.last_login_at') }}</dt>
                        <dd>{{ $portalAccount->last_login_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                    </div>
                </dl>
                <form
                    method="POST"
                    action="{{ route('customers.portal-account.reset', $customer) }}"
                    class="form-stack"
                    novalidate
                >
                    @csrf
                    <h3>{{ __('admin.customers.portal.reset') }}</h3>
                    <p class="field-hint">{{ __('admin.customers.portal.reset_hint') }}</p>
                    <div class="form-grid">
                        <div class="field">
                            <label for="portal-reset-password">{{ __('admin.customers.portal.fields.password') }}</label>
                            <input
                                id="portal-reset-password"
                                type="password"
                                name="password"
                                class="input"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >
                            @include('partials.errors', ['name' => 'password'])
                        </div>
                        <div class="field">
                            <label for="portal-reset-password-confirmation">
                                {{ __('admin.customers.portal.fields.password_confirmation') }}
                            </label>
                            <input
                                id="portal-reset-password-confirmation"
                                type="password"
                                name="password_confirmation"
                                class="input"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >
                            @include('partials.errors', ['name' => 'password_confirmation'])
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">{{ __('admin.customers.portal.reset') }}</button>
                    </div>
                </form>
            @else
                <p class="muted">{{ __('admin.customers.portal.no_account') }}</p>
                <form
                    method="POST"
                    action="{{ route('customers.portal-account.store', $customer) }}"
                    class="form-stack"
                    novalidate
                >
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="portal-phone">{{ __('admin.customers.portal.fields.phone') }}</label>
                            <input
                                id="portal-phone"
                                type="tel"
                                name="phone"
                                value="{{ old('phone', $customer->phone) }}"
                                class="input"
                                maxlength="30"
                                inputmode="tel"
                                required
                            >
                            @include('partials.errors', ['name' => 'phone'])
                        </div>
                        <div class="field">
                            <label for="portal-password">{{ __('admin.customers.portal.fields.password') }}</label>
                            <input
                                id="portal-password"
                                type="password"
                                name="password"
                                class="input"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >
                            @include('partials.errors', ['name' => 'password'])
                        </div>
                        <div class="field">
                            <label for="portal-password-confirmation">
                                {{ __('admin.customers.portal.fields.password_confirmation') }}
                            </label>
                            <input
                                id="portal-password-confirmation"
                                type="password"
                                name="password_confirmation"
                                class="input"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >
                            @include('partials.errors', ['name' => 'password_confirmation'])
                        </div>
                    </div>
                    @include('partials.errors', ['name' => 'account'])
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">{{ __('admin.customers.portal.create') }}</button>
                    </div>
                </form>
            @endif
        </section>
    @endif

    @if ($canCollectDue)
        <section class="card">
            <h2>{{ __('admin.customers.due_collection') }}</h2>
            <form method="POST" action="{{ route('customers.collect-due', $customer) }}" class="form-stack" novalidate>
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="due-amount">{{ __('admin.customers.fields.amount') }}</label>
                        <input
                            id="due-amount"
                            type="number"
                            name="amount"
                            value="{{ old('amount') }}"
                            class="input"
                            min="0.01"
                            max="{{ $currentDue }}"
                            step="0.01"
                            inputmode="decimal"
                            required
                        >
                        @include('partials.errors', ['name' => 'amount'])
                    </div>
                    <div class="field">
                        <label for="due-method">{{ __('admin.customers.fields.payment_method') }}</label>
                        <select id="due-method" name="method" class="input" required>
                            @foreach ($paymentMethodOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('method', 'cash') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'method'])
                    </div>
                    <div class="field">
                        <label for="due-paid-on">{{ __('admin.customers.fields.paid_on') }}</label>
                        <input
                            id="due-paid-on"
                            type="date"
                            name="paid_on"
                            value="{{ old('paid_on', $today) }}"
                            class="input"
                            max="{{ $today }}"
                        >
                        @include('partials.errors', ['name' => 'paid_on'])
                    </div>
                    <div class="field">
                        <label for="due-reference">{{ __('admin.customers.fields.reference') }}</label>
                        <input
                            id="due-reference"
                            type="text"
                            name="reference"
                            value="{{ old('reference') }}"
                            class="input"
                            maxlength="60"
                        >
                        @include('partials.errors', ['name' => 'reference'])
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ __('admin.customers.due_collection') }}</button>
                </div>
            </form>
        </section>
    @endif

    @if ($canAdjustLedger)
        <section class="card">
            <h2>{{ __('admin.customers.ledger_adjustment') }}</h2>
            <form method="POST" action="{{ route('customers.ledger-adjustments.store', $customer) }}" class="form-stack" novalidate>
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="adjust-direction">{{ __('admin.customers.fields.direction') }}</label>
                        <select id="adjust-direction" name="direction" class="input" required>
                            @foreach (['debit', 'credit'] as $direction)
                                <option value="{{ $direction }}" @selected(old('direction', 'debit') === $direction)>
                                    {{ __('admin.customers.directions.'.$direction) }}
                                </option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'direction'])
                    </div>
                    <div class="field">
                        <label for="adjust-amount">{{ __('admin.customers.fields.amount') }}</label>
                        <input
                            id="adjust-amount"
                            type="number"
                            name="amount"
                            value="{{ old('amount') }}"
                            class="input"
                            min="0.01"
                            step="0.01"
                            inputmode="decimal"
                            required
                        >
                        @include('partials.errors', ['name' => 'amount'])
                    </div>
                    <div class="field">
                        <label for="adjust-date">{{ __('admin.customers.fields.entry_date') }}</label>
                        <input
                            id="adjust-date"
                            type="date"
                            name="entry_date"
                            value="{{ old('entry_date', $today) }}"
                            class="input"
                            max="{{ $today }}"
                            required
                        >
                        @include('partials.errors', ['name' => 'entry_date'])
                    </div>
                    <div class="field field-full">
                        <label for="adjust-note">{{ __('admin.customers.fields.note') }}</label>
                        <input
                            id="adjust-note"
                            type="text"
                            name="note"
                            value="{{ old('note') }}"
                            class="input"
                            maxlength="200"
                            required
                        >
                        @include('partials.errors', ['name' => 'note'])
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-secondary">{{ __('admin.customers.ledger_adjustment') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section class="card table-wrap">
        <h2>{{ __('admin.customers.fields.invoices') }}</h2>
        @if ($sales->isEmpty())
            <p class="muted">{{ __('admin.customers.empty_sales') }}</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.sales.fields.invoice_no') }}</th>
                        <th>{{ __('admin.sales.fields.sold_on') }}</th>
                        <th>{{ __('admin.sales.fields.total') }}</th>
                        <th>{{ __('admin.customers.fields.outstanding') }}</th>
                        <th>{{ __('admin.sales.fields.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sales as $sale)
                        <tr>
                            <td data-label="{{ __('admin.sales.fields.invoice_no') }}">
                                @can('sales.view')
                                    <a href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_no }}</a>
                                @else
                                    {{ $sale->invoice_no }}
                                @endcan
                            </td>
                            <td data-label="{{ __('admin.sales.fields.sold_on') }}">{{ $sale->sold_on?->format('d/m/Y') }}</td>
                            <td data-label="{{ __('admin.sales.fields.total') }}">{{ $sale->total }}</td>
                            <td data-label="{{ __('admin.customers.fields.outstanding') }}">
                                {{ $sale->isCancelled() ? '—' : ($saleOutstanding[$sale->getKey()] ?? $sale->due_amount) }}
                            </td>
                            <td data-label="{{ __('admin.sales.fields.status') }}">
                                <span class="badge {{ $sale->isCancelled() ? 'badge-muted' : 'badge-success' }}">
                                    {{ $sale->status->label() }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="card table-wrap">
        <h2>{{ __('admin.customers.ledger') }}</h2>
        @if ($ledgerEntries->isEmpty())
            <p class="muted">{{ __('admin.customers.empty_ledger') }}</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.customers.fields.entry_date') }}</th>
                        <th>{{ __('admin.customers.fields.entry_type') }}</th>
                        <th>{{ __('admin.customers.fields.debit') }}</th>
                        <th>{{ __('admin.customers.fields.credit') }}</th>
                        <th>{{ __('admin.customers.fields.balance_after') }}</th>
                        <th>{{ __('admin.customers.fields.note') }}</th>
                        <th>{{ __('admin.customers.fields.created_by') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($ledgerEntries as $entry)
                        <tr>
                            <td data-label="{{ __('admin.customers.fields.entry_date') }}">{{ $entry->entry_date?->format('d/m/Y') }}</td>
                            <td data-label="{{ __('admin.customers.fields.entry_type') }}">{{ $entry->entry_type->label() }}</td>
                            <td data-label="{{ __('admin.customers.fields.debit') }}">{{ $entry->debit }}</td>
                            <td data-label="{{ __('admin.customers.fields.credit') }}">{{ $entry->credit }}</td>
                            <td data-label="{{ __('admin.customers.fields.balance_after') }}"><strong>{{ $entry->balance_after }}</strong></td>
                            <td data-label="{{ __('admin.customers.fields.note') }}">{{ $entry->note ?: '—' }}</td>
                            <td data-label="{{ __('admin.customers.fields.created_by') }}">{{ $entry->creator?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="card table-wrap">
        <h2>{{ __('admin.customers.fields.vouchers') }}</h2>
        @if ($vouchers->isEmpty())
            <p class="muted">{{ __('admin.customers.empty_vouchers') }}</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.customers.fields.voucher_code') }}</th>
                        <th>{{ __('admin.customers.fields.voucher_amount') }}</th>
                        <th>{{ __('admin.customers.fields.voucher_balance_col') }}</th>
                        <th>{{ __('admin.customers.fields.issued_on') }}</th>
                        <th>{{ __('admin.customers.fields.expires_on') }}</th>
                        <th>{{ __('admin.customers.fields.status') }}</th>
                        <th>{{ __('admin.customers.fields.source') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($vouchers as $voucher)
                        <tr>
                            <td data-label="{{ __('admin.customers.fields.voucher_code') }}">
                                @if ($canViewVouchers)
                                    <a href="{{ route('vouchers.show', $voucher) }}">{{ $voucher->code }}</a>
                                @else
                                    {{ $voucher->code }}
                                @endif
                            </td>
                            <td data-label="{{ __('admin.customers.fields.voucher_amount') }}">{{ $voucher->amount }}</td>
                            <td data-label="{{ __('admin.customers.fields.voucher_balance_col') }}">
                                {{ $voucherBalances[$voucher->getKey()] ?? '0.00' }}
                            </td>
                            <td data-label="{{ __('admin.customers.fields.issued_on') }}">{{ $voucher->issued_on?->format('d/m/Y') }}</td>
                            <td data-label="{{ __('admin.customers.fields.expires_on') }}">{{ $voucher->expires_on?->format('d/m/Y') }}</td>
                            <td data-label="{{ __('admin.customers.fields.status') }}">
                                <span class="badge {{ $voucher->isActive() ? 'badge-success' : 'badge-muted' }}">
                                    {{ $voucher->status->label() }}
                                </span>
                            </td>
                            <td data-label="{{ __('admin.customers.fields.source') }}">{{ $voucher->source->label() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
