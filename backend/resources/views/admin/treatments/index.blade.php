@extends('layouts.app')

@section('title', __('admin.treatments.title'))

@section('content')
    @php
        $locale = app()->getLocale();
        $colspan = 10 + ($canSeeCosts ? 2 : 0) + ($canVoid ? 1 : 0);
        $selectedWithdrawal = old('withdrawal_applies_to', []);
        if (! is_array($selectedWithdrawal)) {
            $selectedWithdrawal = [];
        }
        $selectedWithdrawal = array_map('strval', $selectedWithdrawal);
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.treatments.title') }}</h1>
            <p class="muted">{{ __('admin.treatments.quick_hint') }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('treatments.index') }}" class="filter-bar" role="search">
        <label class="sr-only" for="treatment-filter-unit">{{ __('admin.treatments.fields.unit') }}</label>
        <select id="treatment-filter-unit" name="livestock_unit_id" class="input">
            <option value="">{{ __('admin.common.none') }}</option>
            @foreach ($unitOptions as $value => $label)
                <option value="{{ $value }}" @selected((string) $selectedUnitId === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('admin.common.filter') }}</button>
        @if ($selectedUnitId !== null)
            <a href="{{ route('treatments.index') }}" class="btn btn-secondary">{{ __('admin.common.reset') }}</a>
        @endif
    </form>

    @if ($canManage)
        <section class="card">
            <h2>{{ __('admin.treatments.quick_entry') }}</h2>
            <p class="field-hint">{{ __('admin.treatments.quick_hint') }}</p>

            <form method="POST" action="{{ route('treatments.store') }}" class="form-stack" novalidate>
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="treatment-kind">{{ __('admin.treatments.fields.kind') }}</label>
                        <select id="treatment-kind" name="kind" class="input" required>
                            @foreach ($kindOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('kind') === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'kind'])
                    </div>

                    <div class="field">
                        <label for="treatment-given-on">{{ __('admin.treatments.fields.date') }}</label>
                        <input
                            id="treatment-given-on"
                            type="date"
                            name="given_on"
                            value="{{ old('given_on', $today) }}"
                            class="input"
                            max="{{ $today }}"
                            required
                        >
                        @include('partials.errors', ['name' => 'given_on'])
                    </div>

                    <div class="field">
                        <label for="treatment-unit">{{ __('admin.treatments.fields.unit') }}</label>
                        <select id="treatment-unit" name="livestock_unit_id" class="input" required>
                            <option value="">{{ __('admin.common.none') }}</option>
                            @foreach ($unitOptions as $value => $label)
                                <option
                                    value="{{ $value }}"
                                    @selected((string) old('livestock_unit_id', $selectedUnitId) === (string) $value)
                                >{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'livestock_unit_id'])
                    </div>

                    <div class="field">
                        <label for="treatment-item">{{ __('admin.treatments.fields.item') }}</label>
                        <select id="treatment-item" name="item_id" class="input" required>
                            <option value="">{{ __('admin.common.none') }}</option>
                            @foreach ($itemOptions as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('item_id') === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'item_id'])
                    </div>

                    <div class="field">
                        <label for="treatment-dose-text">{{ __('admin.treatments.fields.dose_text') }}</label>
                        <input
                            id="treatment-dose-text"
                            type="text"
                            name="dose_text"
                            value="{{ old('dose_text') }}"
                            class="input"
                            maxlength="100"
                            required
                        >
                        @include('partials.errors', ['name' => 'dose_text'])
                    </div>

                    <div class="field">
                        <label for="treatment-quantity">{{ __('admin.treatments.fields.quantity') }}</label>
                        <input
                            id="treatment-quantity"
                            type="number"
                            name="quantity"
                            value="{{ old('quantity') }}"
                            class="input"
                            min="0"
                            step="0.001"
                            inputmode="decimal"
                            required
                        >
                        @include('partials.errors', ['name' => 'quantity'])
                    </div>

                    <div class="field">
                        <label for="treatment-withdrawal-until">{{ __('admin.treatments.fields.withdrawal_until') }}</label>
                        <input
                            id="treatment-withdrawal-until"
                            type="date"
                            name="withdrawal_until"
                            value="{{ old('withdrawal_until') }}"
                            class="input"
                        >
                        @include('partials.errors', ['name' => 'withdrawal_until'])
                    </div>

                    <fieldset class="field">
                        <legend>{{ __('admin.treatments.fields.withdrawal_applies_to') }}</legend>
                        @foreach ($withdrawalOptions as $value => $label)
                            <label class="checkbox">
                                <input
                                    type="checkbox"
                                    name="withdrawal_applies_to[]"
                                    value="{{ $value }}"
                                    @checked(in_array((string) $value, $selectedWithdrawal, true))
                                >
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                        @include('partials.errors', ['name' => 'withdrawal_applies_to'])
                    </fieldset>

                    <div class="field">
                        <label for="treatment-next-due-on">{{ __('admin.treatments.fields.next_due_on') }}</label>
                        <input
                            id="treatment-next-due-on"
                            type="date"
                            name="next_due_on"
                            value="{{ old('next_due_on') }}"
                            class="input"
                        >
                        @include('partials.errors', ['name' => 'next_due_on'])
                    </div>

                    <div class="field field-full">
                        <label for="treatment-notes">{{ __('admin.treatments.fields.notes') }}</label>
                        <textarea id="treatment-notes" name="notes" class="input" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
                        @include('partials.errors', ['name' => 'notes'])
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ __('admin.treatments.record') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section class="card table-wrap">
        <h2>{{ __('admin.treatments.list_title') }}</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.treatments.fields.date') }}</th>
                    <th>{{ __('admin.treatments.fields.unit') }}</th>
                    <th>{{ __('admin.treatments.fields.item') }}</th>
                    <th>{{ __('admin.treatments.fields.kind') }}</th>
                    <th>{{ __('admin.treatments.fields.dose_text') }}</th>
                    <th>{{ __('admin.treatments.fields.quantity') }}</th>
                    @if ($canSeeCosts)
                        <th>{{ __('admin.treatments.fields.unit_cost') }}</th>
                        <th>{{ __('admin.treatments.fields.total_cost') }}</th>
                    @endif
                    <th>{{ __('admin.treatments.fields.withdrawal_until') }}</th>
                    <th>{{ __('admin.treatments.fields.next_due_on') }}</th>
                    <th>{{ __('admin.treatments.fields.notes') }}</th>
                    <th>{{ __('admin.treatments.fields.status') }}</th>
                    @if ($canVoid)
                        <th>{{ __('admin.common.actions') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($treatments as $treatment)
                    @php
                        $withdrawalLabels = [];
                        foreach ((array) ($treatment->withdrawal_applies_to ?? []) as $type) {
                            $enum = \App\Enums\WithdrawalType::tryFrom((string) $type);
                            if ($enum !== null) {
                                $withdrawalLabels[] = $enum->label();
                            }
                        }
                    @endphp
                    <tr class="{{ $treatment->isVoided() ? 'row-voided' : '' }}">
                        <td data-label="{{ __('admin.treatments.fields.date') }}">
                            {{ $treatment->given_on?->format('d/m/Y') }}
                        </td>
                        <td data-label="{{ __('admin.treatments.fields.unit') }}">
                            @if ($treatment->livestockUnit)
                                <a href="{{ route('livestock-units.show', $treatment->livestockUnit) }}">
                                    {{ $treatment->livestockUnit->code }}
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('admin.treatments.fields.item') }}">
                            {{ $treatment->item ? ($locale === 'bn' ? $treatment->item->name_bn : $treatment->item->name_en) : '—' }}
                        </td>
                        <td data-label="{{ __('admin.treatments.fields.kind') }}">
                            {{ $treatment->kind?->label() }}
                        </td>
                        <td data-label="{{ __('admin.treatments.fields.dose_text') }}">{{ $treatment->dose_text }}</td>
                        <td data-label="{{ __('admin.treatments.fields.quantity') }}">{{ $treatment->quantity }}</td>
                        @if ($canSeeCosts)
                            <td data-label="{{ __('admin.treatments.fields.unit_cost') }}">{{ $treatment->unit_cost }}</td>
                            <td data-label="{{ __('admin.treatments.fields.total_cost') }}">{{ $treatment->total_cost }}</td>
                        @endif
                        <td data-label="{{ __('admin.treatments.fields.withdrawal_until') }}">
                            @if ($treatment->withdrawal_until)
                                {{ $treatment->withdrawal_until->format('d/m/Y') }}
                                <div class="muted">{{ implode(', ', $withdrawalLabels) }}</div>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('admin.treatments.fields.next_due_on') }}">
                            {{ $treatment->next_due_on?->format('d/m/Y') ?? '—' }}
                        </td>
                        <td data-label="{{ __('admin.treatments.fields.notes') }}">{{ $treatment->notes ?: '—' }}</td>
                        <td data-label="{{ __('admin.treatments.fields.status') }}">
                            @if ($treatment->isVoided())
                                <span class="badge badge-muted">{{ __('admin.treatments.fields.voided') }}</span>
                                <div class="muted">{{ $treatment->void_reason }}</div>
                                <div class="muted">{{ $treatment->voided_at?->format('d/m/Y H:i') }}</div>
                            @else
                                <span class="badge badge-success">{{ __('admin.common.active') }}</span>
                            @endif
                        </td>
                        @if ($canVoid)
                            <td data-label="{{ __('admin.common.actions') }}">
                                @if (! $treatment->isVoided())
                                    <form
                                        method="POST"
                                        action="{{ route('treatments.void', $treatment) }}"
                                        class="inline-form"
                                        data-confirm="{{ __('admin.common.confirm_delete') }}"
                                    >
                                        @csrf
                                        <label class="sr-only" for="treatment-void-{{ $treatment->id }}">
                                            {{ __('admin.treatments.fields.void_reason') }}
                                        </label>
                                        <input
                                            id="treatment-void-{{ $treatment->id }}"
                                            type="text"
                                            name="void_reason"
                                            class="input input-sm"
                                            minlength="3"
                                            maxlength="200"
                                            required
                                            placeholder="{{ __('admin.treatments.fields.void_reason') }}"
                                        >
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            {{ __('admin.treatments.fields.void_action') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $colspan }}" class="empty-cell">{{ __('admin.treatments.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @include('partials.pagination', ['paginator' => $treatments])
@endsection
