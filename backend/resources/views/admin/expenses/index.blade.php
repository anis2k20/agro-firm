@extends('layouts.app')

@section('title', __('admin.expenses.title'))

@section('content')
    @php
        $colspan = 6 + ($canVoid ? 1 : 0);
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.expenses.title') }}</h1>
            <p class="muted">{{ __('admin.expenses.create_hint') }}</p>
        </div>
        @if ($canManage)
            <a href="{{ route('expenses.create') }}" class="btn btn-primary">{{ __('admin.expenses.new') }}</a>
        @endif
    </div>

    <section class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.expenses.fields.expense_date') }}</th>
                    <th>{{ __('admin.expenses.fields.category') }}</th>
                    <th>{{ __('admin.expenses.fields.amount') }}</th>
                    <th>{{ __('admin.expenses.fields.description') }}</th>
                    <th>{{ __('admin.expenses.fields.livestock_unit') }}</th>
                    <th>{{ __('admin.expenses.fields.status') }}</th>
                    @if ($canVoid)
                        <th>{{ __('admin.common.actions') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($expenses as $expense)
                    <tr class="{{ $expense->isVoided() ? 'row-voided' : '' }}">
                        <td data-label="{{ __('admin.expenses.fields.expense_date') }}">
                            {{ $expense->expense_date?->format('d/m/Y') }}
                        </td>
                        <td data-label="{{ __('admin.expenses.fields.category') }}">
                            {{ $expense->category?->label() }}
                        </td>
                        <td data-label="{{ __('admin.expenses.fields.amount') }}">{{ $expense->amount }}</td>
                        <td data-label="{{ __('admin.expenses.fields.description') }}">{{ $expense->description }}</td>
                        <td data-label="{{ __('admin.expenses.fields.livestock_unit') }}">
                            @if ($expense->is_shared)
                                <span class="badge badge-warning">{{ __('admin.expenses.fields.shared') }}</span>
                                <div class="muted">
                                    {{ __('admin.expenses.fields.allocated_total') }} {{ $expense->allocatedTotal() }}
                                </div>
                                <div class="muted">
                                    {{ __('admin.expenses.fields.unallocated') }} {{ $expense->unallocatedAmount() }}
                                </div>
                                @foreach ($expense->allocations as $allocation)
                                    <div class="muted">
                                        {{ $allocation->sector?->label() }}:
                                        {{ $allocation->percent }}% ({{ $allocation->amount }})
                                    </div>
                                @endforeach
                            @else
                                <span class="badge badge-muted">{{ __('admin.expenses.fields.direct') }}</span>
                                @if ($expense->livestockUnit)
                                    <div>
                                        <a href="{{ route('livestock-units.show', $expense->livestockUnit) }}">
                                            {{ $expense->livestockUnit->code }}
                                        </a>
                                    </div>
                                @endif
                            @endif
                        </td>
                        <td data-label="{{ __('admin.expenses.fields.status') }}">
                            @if ($expense->isVoided())
                                <span class="badge badge-muted">{{ __('admin.expenses.fields.voided') }}</span>
                                <div class="muted">{{ $expense->void_reason }}</div>
                                <div class="muted">{{ $expense->voided_at?->format('d/m/Y H:i') }}</div>
                            @else
                                <span class="badge badge-success">{{ __('admin.common.active') }}</span>
                            @endif
                        </td>
                        @if ($canVoid)
                            <td data-label="{{ __('admin.common.actions') }}">
                                @if (! $expense->isVoided())
                                    <form
                                        method="POST"
                                        action="{{ route('expenses.void', $expense) }}"
                                        class="inline-form"
                                        data-confirm="{{ __('admin.common.confirm_delete') }}"
                                    >
                                        @csrf
                                        <label class="sr-only" for="expense-void-{{ $expense->id }}">
                                            {{ __('admin.expenses.fields.void_reason') }}
                                        </label>
                                        <input
                                            id="expense-void-{{ $expense->id }}"
                                            type="text"
                                            name="void_reason"
                                            class="input input-sm"
                                            minlength="3"
                                            maxlength="200"
                                            required
                                            placeholder="{{ __('admin.expenses.fields.void_reason') }}"
                                        >
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            {{ __('admin.expenses.fields.void_action') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $colspan }}" class="empty-cell">{{ __('admin.expenses.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @include('partials.pagination', ['paginator' => $expenses])
@endsection
