@extends('layouts.app')

@section('title', __('admin.livestock.detail_title', ['code' => $unit->code]))

@section('content')
    @php
        $statusClass = match ($unit->status->value) {
            'running' => 'badge-success',
            'partially_sold' => 'badge-warning',
            default => 'badge-muted',
        };
        $speciesLabel = $unit->species
            ? (app()->getLocale() === 'bn' ? $unit->species->name_bn : $unit->species->name_en)
            : __('admin.livestock.fields.mixed');
    @endphp

    <div class="page-header">
        <div>
            <h1>
                {{ __('admin.livestock.detail_title', ['code' => $unit->code]) }}
                <span class="badge {{ $statusClass }}">{{ $unit->status->label() }}</span>
            </h1>
            <p class="muted">{{ $unit->tracking_mode->label() }} — {{ $speciesLabel }}</p>
        </div>
        <a href="{{ route('livestock-units.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    </div>

    <nav class="tabs" aria-label="{{ __('admin.livestock.title') }}">
        <a href="#overview" class="tab is-active">{{ __('admin.livestock.sections.overview') }}</a>
        <a href="#events" class="tab">{{ __('admin.livestock.sections.events') }}</a>
        @if ($canSeeFeedings)
            <a href="#feedings" class="tab">{{ __('admin.livestock.sections.feedings') }}</a>
        @endif
        @if ($canSeeTreatments)
            <a href="#treatments" class="tab">{{ __('admin.livestock.sections.treatments') }}</a>
        @endif
        @if ($canSeeProductions)
            <a href="#productions" class="tab">{{ __('admin.livestock.sections.productions') }}</a>
        @endif
        @if ($canSeeCosts)
            <a href="#costs" class="tab">{{ __('admin.livestock.sections.costs') }}</a>
        @endif
    </nav>

    <section id="overview" class="card">
        <h2>{{ __('admin.livestock.sections.overview') }}</h2>

        <dl class="detail-grid">
            <div>
                <dt>{{ __('admin.livestock.fields.code') }}</dt>
                <dd>{{ $unit->code }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.tracking_mode') }}</dt>
                <dd>{{ $unit->tracking_mode->label() }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.species') }}</dt>
                <dd>{{ $speciesLabel }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.breed') }}</dt>
                <dd>{{ $unit->breed?->name_en ?? '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.shed') }}</dt>
                <dd>{{ $unit->shed?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.pond') }}</dt>
                <dd>{{ $unit->pond?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.tag_no') }}</dt>
                <dd>{{ $unit->tag_no ?? '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.sex') }}</dt>
                <dd>{{ $unit->sex?->label() ?? '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.dob') }}</dt>
                <dd>{{ $unit->dob?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.dam') }}</dt>
                <dd>
                    @if ($unit->dam)
                        <a href="{{ route('livestock-units.show', $unit->dam) }}">{{ $unit->dam->code }}</a>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.started_on') }}</dt>
                <dd>{{ $unit->started_on?->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.closed_on') }}</dt>
                <dd>{{ $unit->closed_on?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.quantity') }}</dt>
                <dd><strong>{{ $currentQuantity }}</strong></dd>
            </div>
            <div>
                <dt>{{ __('admin.livestock.fields.age') }}</dt>
                <dd>
                    {{ $age['months'] }} {{ __('admin.livestock.fields.months') }}
                    {{ $age['days'] }} {{ __('admin.livestock.fields.days') }}
                </dd>
            </div>
            <div class="detail-full">
                <dt>{{ __('admin.livestock.fields.notes') }}</dt>
                <dd>{{ $unit->notes ?: '—' }}</dd>
            </div>
        </dl>

        <section class="subsection">
            <h3>{{ __('admin.livestock.sections.stockings') }}</h3>
            @if ($unit->stockings->isNotEmpty())
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.livestock.fields.stocking_species') }}</th>
                                <th>{{ __('admin.livestock.fields.stocking_quantity') }}</th>
                                <th>{{ __('admin.livestock.fields.avg_weight_g') }}</th>
                                <th>{{ __('admin.livestock.fields.stocked_on') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($unit->stockings as $stocking)
                                <tr>
                                    <td data-label="{{ __('admin.livestock.fields.stocking_species') }}">
                                        {{ app()->getLocale() === 'bn' ? $stocking->species?->name_bn : $stocking->species?->name_en }}
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.stocking_quantity') }}">
                                        {{ $stocking->quantity }}
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.avg_weight_g') }}">
                                        {{ $stocking->avg_weight_g ?? '—' }}
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.stocked_on') }}">
                                        {{ $stocking->stocked_on?->format('d/m/Y') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">{{ __('admin.livestock.fields.no_stockings') }}</p>
            @endif
        </section>

        @if ($unit->offspring->isNotEmpty())
            <section class="subsection">
                <h3>{{ __('admin.livestock.sections.offspring') }}</h3>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.livestock.fields.code') }}</th>
                                <th>{{ __('admin.livestock.fields.sex') }}</th>
                                <th>{{ __('admin.livestock.fields.dob') }}</th>
                                <th>{{ __('admin.livestock.fields.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($unit->offspring as $child)
                                <tr>
                                    <td data-label="{{ __('admin.livestock.fields.code') }}">
                                        <a href="{{ route('livestock-units.show', $child) }}">{{ $child->code }}</a>
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.sex') }}">
                                        {{ $child->sex?->label() ?? '—' }}
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.dob') }}">
                                        {{ $child->dob?->format('d/m/Y') ?? '—' }}
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.status') }}">
                                        {{ $child->status->label() }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if ($canClose)
            <section class="subsection">
                <h3>{{ __('admin.livestock.sections.close') }}</h3>
                <form
                    method="POST"
                    action="{{ route('livestock-units.close', $unit) }}"
                    class="form-stack"
                    data-confirm="{{ __('admin.livestock.fields.confirm_close_action') }}"
                >
                    @csrf
                    <input type="hidden" name="confirm" value="0">
                    <label class="checkbox">
                        <input type="checkbox" name="confirm" value="1" @checked((bool) old('confirm', false))>
                        <span>{{ __('admin.livestock.fields.confirm_close') }}</span>
                    </label>
                    @include('partials.errors', ['name' => 'confirm'])
                    @include('partials.errors', ['name' => 'status'])
                    <div class="form-actions">
                        <button type="submit" class="btn btn-danger">{{ __('admin.livestock.fields.close_action') }}</button>
                    </div>
                </form>
            </section>
        @endif
    </section>

    <section id="events" class="card">
        <h2>{{ __('admin.livestock.sections.events') }}</h2>

        @if ($allowedEventTypes !== [])
            <section class="subsection">
                <h3>{{ __('admin.livestock.sections.event_form') }}</h3>
                <p class="field-hint">{{ __('admin.livestock.fields.event_form_hint') }}</p>

                <form method="POST" action="{{ route('livestock-units.events.store', $unit) }}" class="form-stack" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="event-type">{{ __('admin.livestock.fields.event_type') }}</label>
                            <select id="event-type" name="type" class="input" required>
                                @foreach ($allowedEventTypes as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @include('partials.errors', ['name' => 'type'])
                        </div>

                        <div class="field">
                            <label for="event-occurred-on">{{ __('admin.livestock.fields.occurred_on') }}</label>
                            <input
                                id="event-occurred-on"
                                name="occurred_on"
                                type="date"
                                value="{{ old('occurred_on', $today) }}"
                                class="input"
                                max="{{ $today }}"
                                required
                            >
                            @include('partials.errors', ['name' => 'occurred_on'])
                        </div>

                        <div class="field">
                            <label for="event-quantity">{{ __('admin.livestock.fields.event_quantity') }}</label>
                            <input
                                id="event-quantity"
                                name="quantity"
                                type="number"
                                value="{{ old('quantity') }}"
                                class="input"
                                min="0"
                                step="0.001"
                                inputmode="decimal"
                            >
                            @include('partials.errors', ['name' => 'quantity'])
                        </div>

                        <div class="field">
                            <label for="event-weight">{{ __('admin.livestock.fields.weight_kg') }}</label>
                            <input
                                id="event-weight"
                                name="weight_kg"
                                type="number"
                                value="{{ old('weight_kg') }}"
                                class="input"
                                min="0"
                                step="0.001"
                                inputmode="decimal"
                            >
                            @include('partials.errors', ['name' => 'weight_kg'])
                        </div>

                        @if ($canManage && $canSeeCosts)
                            <div class="field">
                                <label for="event-amount">{{ __('admin.livestock.fields.amount') }}</label>
                                <input
                                    id="event-amount"
                                    name="amount"
                                    type="number"
                                    value="{{ old('amount') }}"
                                    class="input"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                >
                                @include('partials.errors', ['name' => 'amount'])
                            </div>

                            <div class="field">
                                <label for="event-transport">{{ __('admin.livestock.fields.transport_cost') }}</label>
                                <input
                                    id="event-transport"
                                    name="transport_cost"
                                    type="number"
                                    value="{{ old('transport_cost') }}"
                                    class="input"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                >
                                @include('partials.errors', ['name' => 'transport_cost'])
                            </div>

                            <div class="field">
                                <label for="event-supplier">{{ __('admin.livestock.fields.supplier') }}</label>
                                <select id="event-supplier" name="supplier_id" class="input">
                                    <option value="">{{ __('admin.common.none') }}</option>
                                    @foreach ($supplierOptions as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('supplier_id') === (string) $value)>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @include('partials.errors', ['name' => 'supplier_id'])
                            </div>
                        @endif

                        @if ($canManage)
                            <div class="field">
                                <label for="event-from-shed">{{ __('admin.livestock.fields.from_shed') }}</label>
                                <select id="event-from-shed" name="from_shed_id" class="input">
                                    <option value="">{{ __('admin.common.none') }}</option>
                                    @foreach ($shedOptions as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('from_shed_id') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @include('partials.errors', ['name' => 'from_shed_id'])
                            </div>
                            <div class="field">
                                <label for="event-to-shed">{{ __('admin.livestock.fields.to_shed') }}</label>
                                <select id="event-to-shed" name="to_shed_id" class="input">
                                    <option value="">{{ __('admin.common.none') }}</option>
                                    @foreach ($shedOptions as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('to_shed_id') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @include('partials.errors', ['name' => 'to_shed_id'])
                            </div>
                            <div class="field">
                                <label for="event-from-pond">{{ __('admin.livestock.fields.from_pond') }}</label>
                                <select id="event-from-pond" name="from_pond_id" class="input">
                                    <option value="">{{ __('admin.common.none') }}</option>
                                    @foreach ($pondOptions as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('from_pond_id') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @include('partials.errors', ['name' => 'from_pond_id'])
                            </div>
                            <div class="field">
                                <label for="event-to-pond">{{ __('admin.livestock.fields.to_pond') }}</label>
                                <select id="event-to-pond" name="to_pond_id" class="input">
                                    <option value="">{{ __('admin.common.none') }}</option>
                                    @foreach ($pondOptions as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('to_pond_id') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @include('partials.errors', ['name' => 'to_pond_id'])
                            </div>
                        @endif

                        <div class="field">
                            <label for="event-cause">{{ __('admin.livestock.fields.cause') }}</label>
                            <input
                                id="event-cause"
                                name="cause"
                                type="text"
                                value="{{ old('cause') }}"
                                class="input"
                                maxlength="150"
                            >
                            @include('partials.errors', ['name' => 'cause'])
                        </div>

                        @include('partials.errors', ['name' => 'transfer_location'])

                        @if ($canManage)
                            <div class="field">
                                <label for="child-code">{{ __('admin.livestock.fields.child_code') }}</label>
                                <input
                                    id="child-code"
                                    name="child_code"
                                    type="text"
                                    value="{{ old('child_code') }}"
                                    class="input"
                                    maxlength="30"
                                >
                                @include('partials.errors', ['name' => 'child_code'])
                            </div>
                            <div class="field">
                                <label for="child-tag">{{ __('admin.livestock.fields.child_tag_no') }}</label>
                                <input
                                    id="child-tag"
                                    name="child_tag_no"
                                    type="text"
                                    value="{{ old('child_tag_no') }}"
                                    class="input"
                                    maxlength="40"
                                >
                                @include('partials.errors', ['name' => 'child_tag_no'])
                            </div>
                            <div class="field">
                                <label for="child-sex">{{ __('admin.livestock.fields.child_sex') }}</label>
                                <select id="child-sex" name="child_sex" class="input">
                                    <option value="">{{ __('admin.common.none') }}</option>
                                    @foreach ($sexOptions as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('child_sex') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @include('partials.errors', ['name' => 'child_sex'])
                            </div>
                            <div class="field">
                                <label for="child-weight">{{ __('admin.livestock.fields.child_weight_kg') }}</label>
                                <input
                                    id="child-weight"
                                    name="child_weight_kg"
                                    type="number"
                                    value="{{ old('child_weight_kg') }}"
                                    class="input"
                                    min="0"
                                    step="0.001"
                                    inputmode="decimal"
                                >
                                @include('partials.errors', ['name' => 'child_weight_kg'])
                            </div>
                        @endif

                        <div class="field field-full">
                            <label for="event-notes">{{ __('admin.livestock.fields.event_notes') }}</label>
                            <textarea id="event-notes" name="notes" class="input" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
                            @include('partials.errors', ['name' => 'notes'])
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">{{ __('admin.livestock.fields.record_event') }}</button>
                    </div>
                </form>
            </section>
        @else
            <p class="muted">{{ __('admin.livestock.fields.no_event_permission') }}</p>
        @endif

        <section class="subsection">
            <h3>{{ __('admin.livestock.sections.events') }}</h3>
            @if ($unit->events->isNotEmpty())
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.livestock.fields.occurred_on') }}</th>
                                <th>{{ __('admin.livestock.fields.event_type') }}</th>
                                <th>{{ __('admin.livestock.fields.event_quantity') }}</th>
                                <th>{{ __('admin.livestock.fields.weight_kg') }}</th>
                                <th>{{ __('admin.livestock.fields.cause') }}</th>
                                @if ($canSeeCosts)
                                    <th>{{ __('admin.livestock.fields.amount') }}</th>
                                    <th>{{ __('admin.livestock.fields.transport_cost') }}</th>
                                @endif
                                <th>{{ __('admin.livestock.fields.notes') }}</th>
                                <th>{{ __('admin.livestock.fields.status') }}</th>
                                @if ($canVoid)
                                    <th>{{ __('admin.common.actions') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($unit->events as $event)
                                <tr class="{{ $event->isVoided() ? 'row-voided' : '' }}">
                                    <td data-label="{{ __('admin.livestock.fields.occurred_on') }}">
                                        {{ $event->occurred_on?->format('d/m/Y') }}
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.event_type') }}">
                                        {{ $event->type->label() }}
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.event_quantity') }}">
                                        {{ $event->quantity ?? '—' }}
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.weight_kg') }}">
                                        {{ $event->weight_kg ?? '—' }}
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.cause') }}">
                                        {{ $event->cause ?? '—' }}
                                        @if ($event->type->value === 'transfer')
                                            <div class="muted">
                                                {{ $event->fromShed?->name ?? $event->fromPond?->name ?? '—' }}
                                                →
                                                {{ $event->toShed?->name ?? $event->toPond?->name ?? '—' }}
                                            </div>
                                        @endif
                                    </td>
                                    @if ($canSeeCosts)
                                        <td data-label="{{ __('admin.livestock.fields.amount') }}">
                                            {{ $event->amount }}
                                            @if ($event->supplier)
                                                <div class="muted">{{ $event->supplier->name }}</div>
                                            @endif
                                        </td>
                                        <td data-label="{{ __('admin.livestock.fields.transport_cost') }}">
                                            {{ $event->transport_cost }}
                                        </td>
                                    @endif
                                    <td data-label="{{ __('admin.livestock.fields.notes') }}">
                                        {{ $event->notes ?: '—' }}
                                    </td>
                                    <td data-label="{{ __('admin.livestock.fields.status') }}">
                                        @if ($event->isVoided())
                                            <span class="badge badge-muted">{{ __('admin.livestock.fields.voided') }}</span>
                                            <div class="muted">{{ $event->void_reason }}</div>
                                            <div class="muted">{{ $event->voided_at?->format('d/m/Y H:i') }}</div>
                                        @else
                                            <span class="badge badge-success">{{ __('admin.common.active') }}</span>
                                        @endif
                                    </td>
                                    @if ($canVoid)
                                        <td data-label="{{ __('admin.common.actions') }}">
                                            @if (! $event->isVoided())
                                                <form
                                                    method="POST"
                                                    action="{{ route('livestock-units.events.void', [$unit, $event]) }}"
                                                    class="inline-form"
                                                    data-confirm="{{ __('admin.master.confirm_delete') }}"
                                                >
                                                    @csrf
                                                    <label class="sr-only" for="void-reason-{{ $event->id }}">
                                                        {{ __('admin.livestock.fields.void_reason') }}
                                                    </label>
                                                    <input
                                                        id="void-reason-{{ $event->id }}"
                                                        type="text"
                                                        name="void_reason"
                                                        class="input input-sm"
                                                        maxlength="200"
                                                        required
                                                        placeholder="{{ __('admin.livestock.fields.void_reason') }}"
                                                    >
                                                    <button type="submit" class="btn btn-danger btn-sm">
                                                        {{ __('admin.livestock.fields.void_action') }}
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">{{ __('admin.livestock.fields.no_events') }}</p>
            @endif
        </section>
    </section>

    @if ($canSeeFeedings)
        <section id="feedings" class="card">
            <div class="page-header">
                <h2>{{ __('admin.livestock.sections.feedings') }}</h2>
                <a href="{{ route('feedings.index', ['livestock_unit_id' => $unit->id]) }}" class="btn btn-secondary btn-sm">
                    {{ __('admin.feedings.title') }}
                </a>
            </div>

            @if ($feedings->isNotEmpty())
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.feedings.fields.date') }}</th>
                                <th>{{ __('admin.feedings.fields.item') }}</th>
                                <th>{{ __('admin.feedings.fields.quantity') }}</th>
                                @if ($canSeeCosts)
                                    <th>{{ __('admin.feedings.fields.unit_cost') }}</th>
                                    <th>{{ __('admin.feedings.fields.total_cost') }}</th>
                                @endif
                                <th>{{ __('admin.feedings.fields.notes') }}</th>
                                <th>{{ __('admin.feedings.fields.status') }}</th>
                                @if ($canVoid)
                                    <th>{{ __('admin.common.actions') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($feedings as $feeding)
                                <tr class="{{ $feeding->isVoided() ? 'row-voided' : '' }}">
                                    <td data-label="{{ __('admin.feedings.fields.date') }}">
                                        {{ $feeding->fed_on?->format('d/m/Y') }}
                                    </td>
                                    <td data-label="{{ __('admin.feedings.fields.item') }}">
                                        {{ $feeding->item ? (app()->getLocale() === 'bn' ? $feeding->item->name_bn : $feeding->item->name_en) : '—' }}
                                    </td>
                                    <td data-label="{{ __('admin.feedings.fields.quantity') }}">{{ $feeding->quantity }}</td>
                                    @if ($canSeeCosts)
                                        <td data-label="{{ __('admin.feedings.fields.unit_cost') }}">{{ $feeding->unit_cost }}</td>
                                        <td data-label="{{ __('admin.feedings.fields.total_cost') }}">{{ $feeding->total_cost }}</td>
                                    @endif
                                    <td data-label="{{ __('admin.feedings.fields.notes') }}">{{ $feeding->notes ?: '—' }}</td>
                                    <td data-label="{{ __('admin.feedings.fields.status') }}">
                                        @if ($feeding->isVoided())
                                            <span class="badge badge-muted">{{ __('admin.feedings.fields.voided') }}</span>
                                            <div class="muted">{{ $feeding->void_reason }}</div>
                                        @else
                                            <span class="badge badge-success">{{ __('admin.common.active') }}</span>
                                        @endif
                                    </td>
                                    @if ($canVoid)
                                        <td data-label="{{ __('admin.common.actions') }}">
                                            @if (! $feeding->isVoided())
                                                <form
                                                    method="POST"
                                                    action="{{ route('feedings.void', $feeding) }}"
                                                    class="inline-form"
                                                    data-confirm="{{ __('admin.common.confirm_delete') }}"
                                                >
                                                    @csrf
                                                    <label class="sr-only" for="unit-feeding-void-{{ $feeding->id }}">
                                                        {{ __('admin.feedings.fields.void_reason') }}
                                                    </label>
                                                    <input
                                                        id="unit-feeding-void-{{ $feeding->id }}"
                                                        type="text"
                                                        name="void_reason"
                                                        class="input input-sm"
                                                        minlength="3"
                                                        maxlength="200"
                                                        required
                                                        placeholder="{{ __('admin.feedings.fields.void_reason') }}"
                                                    >
                                                    <button type="submit" class="btn btn-danger btn-sm">
                                                        {{ __('admin.feedings.fields.void_action') }}
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">{{ __('admin.feedings.empty') }}</p>
            @endif
        </section>
    @endif

    @if ($canSeeTreatments)
        <section id="treatments" class="card">
            <div class="page-header">
                <h2>{{ __('admin.livestock.sections.treatments') }}</h2>
                <a href="{{ route('treatments.index', ['livestock_unit_id' => $unit->id]) }}" class="btn btn-secondary btn-sm">
                    {{ __('admin.treatments.title') }}
                </a>
            </div>

            @if ($treatments->isNotEmpty())
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.treatments.fields.date') }}</th>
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
                            @foreach ($treatments as $treatment)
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
                                    <td data-label="{{ __('admin.treatments.fields.item') }}">
                                        {{ $treatment->item ? (app()->getLocale() === 'bn' ? $treatment->item->name_bn : $treatment->item->name_en) : '—' }}
                                    </td>
                                    <td data-label="{{ __('admin.treatments.fields.kind') }}">{{ $treatment->kind?->label() }}</td>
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
                                                    <label class="sr-only" for="unit-treatment-void-{{ $treatment->id }}">
                                                        {{ __('admin.treatments.fields.void_reason') }}
                                                    </label>
                                                    <input
                                                        id="unit-treatment-void-{{ $treatment->id }}"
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
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">{{ __('admin.treatments.empty') }}</p>
            @endif
        </section>
    @endif

    @if ($canSeeProductions)
        <section id="productions" class="card">
            <div class="page-header">
                <h2>{{ __('admin.livestock.sections.productions') }}</h2>
                <a href="{{ route('productions.index', ['livestock_unit_id' => $unit->id]) }}" class="btn btn-secondary btn-sm">
                    {{ __('admin.productions.title') }}
                </a>
            </div>

            @include('partials.errors', ['name' => 'production'])

            @if ($productions->isNotEmpty())
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.productions.fields.date') }}</th>
                                <th>{{ __('admin.productions.fields.product') }}</th>
                                <th>{{ __('admin.productions.fields.quantity') }}</th>
                                <th>{{ __('admin.productions.fields.lot_remaining') }}</th>
                                <th>{{ __('admin.productions.fields.notes') }}</th>
                                <th>{{ __('admin.productions.fields.status') }}</th>
                                @if ($canVoid)
                                    <th>{{ __('admin.common.actions') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($productions as $production)
                                <tr class="{{ $production->isVoided() ? 'row-voided' : '' }}">
                                    <td data-label="{{ __('admin.productions.fields.date') }}">
                                        {{ $production->produced_on?->format('d/m/Y') }}
                                    </td>
                                    <td data-label="{{ __('admin.productions.fields.product') }}">
                                        {{ $production->product ? (app()->getLocale() === 'bn' ? $production->product->name_bn : $production->product->name_en) : '—' }}
                                    </td>
                                    <td data-label="{{ __('admin.productions.fields.quantity') }}">{{ $production->quantity }}</td>
                                    <td data-label="{{ __('admin.productions.fields.lot_remaining') }}">
                                        {{ $production->lot?->quantity_remaining ?? '—' }}
                                    </td>
                                    <td data-label="{{ __('admin.productions.fields.notes') }}">{{ $production->notes ?: '—' }}</td>
                                    <td data-label="{{ __('admin.productions.fields.status') }}">
                                        @if ($production->isVoided())
                                            <span class="badge badge-muted">{{ __('admin.productions.fields.voided') }}</span>
                                            <div class="muted">{{ $production->void_reason }}</div>
                                        @else
                                            <span class="badge badge-success">{{ __('admin.common.active') }}</span>
                                        @endif
                                    </td>
                                    @if ($canVoid)
                                        <td data-label="{{ __('admin.common.actions') }}">
                                            @if (! $production->isVoided())
                                                <form
                                                    method="POST"
                                                    action="{{ route('productions.void', $production) }}"
                                                    class="inline-form"
                                                    data-confirm="{{ __('admin.common.confirm_delete') }}"
                                                >
                                                    @csrf
                                                    <label class="sr-only" for="unit-production-void-{{ $production->id }}">
                                                        {{ __('admin.productions.fields.void_reason') }}
                                                    </label>
                                                    <input
                                                        id="unit-production-void-{{ $production->id }}"
                                                        type="text"
                                                        name="void_reason"
                                                        class="input input-sm"
                                                        minlength="3"
                                                        maxlength="200"
                                                        required
                                                        placeholder="{{ __('admin.productions.fields.void_reason') }}"
                                                    >
                                                    <button type="submit" class="btn btn-danger btn-sm">
                                                        {{ __('admin.productions.fields.void_action') }}
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="muted">{{ __('admin.productions.empty') }}</p>
            @endif
        </section>
    @endif

    @if ($canSeeCosts && $unitCostSummary !== null)
        <section id="costs" class="card">
            <h2>{{ __('admin.livestock.sections.costs') }}</h2>
            <p class="muted">{{ __('admin.costs.hint') }}</p>

            <dl class="detail-grid">
                <div>
                    <dt>{{ __('admin.costs.fields.purchase') }}</dt>
                    <dd>{{ $unitCostSummary['purchase'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('admin.costs.fields.transport') }}</dt>
                    <dd>{{ $unitCostSummary['transport'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('admin.costs.fields.feeding') }}</dt>
                    <dd>{{ $unitCostSummary['feeding'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('admin.costs.fields.treatment') }}</dt>
                    <dd>{{ $unitCostSummary['treatment'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('admin.costs.fields.direct_expenses') }}</dt>
                    <dd>{{ $unitCostSummary['direct_expenses'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('admin.costs.fields.total') }}</dt>
                    <dd><strong>{{ $unitCostSummary['total'] }}</strong></dd>
                </div>
            </dl>
        </section>
    @endif
@endsection
