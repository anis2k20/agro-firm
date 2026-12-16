@extends('layouts.app')

@section('title', __('admin.vaccine_schedules.title'))

@section('content')
    @php
        $locale = app()->getLocale();
        $colspan = 5 + ($canManage ? 1 : 0);
    @endphp

    <div class="page-header">
        <div>
            <h1>{{ __('admin.vaccine_schedules.title') }}</h1>
            <p class="muted">{{ __('admin.vaccine_schedules.create_hint') }}</p>
        </div>
    </div>

    @if ($canManage)
        <section class="card">
            <h2>{{ __('admin.vaccine_schedules.new') }}</h2>

            <form method="POST" action="{{ route('vaccine-schedules.store') }}" class="form-stack" novalidate>
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="schedule-unit">{{ __('admin.vaccine_schedules.fields.unit') }}</label>
                        <select id="schedule-unit" name="livestock_unit_id" class="input" required>
                            <option value="">{{ __('admin.common.none') }}</option>
                            @foreach ($unitOptions as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('livestock_unit_id') === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'livestock_unit_id'])
                    </div>

                    <div class="field">
                        <label for="schedule-item">{{ __('admin.vaccine_schedules.fields.item') }}</label>
                        <select id="schedule-item" name="item_id" class="input">
                            <option value="">{{ __('admin.vaccine_schedules.fields.no_item') }}</option>
                            @foreach ($itemOptions as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('item_id') === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @include('partials.errors', ['name' => 'item_id'])
                    </div>

                    <div class="field">
                        <label for="schedule-title">{{ __('admin.vaccine_schedules.fields.title') }}</label>
                        <input
                            id="schedule-title"
                            type="text"
                            name="title"
                            value="{{ old('title') }}"
                            class="input"
                            maxlength="150"
                            required
                        >
                        @include('partials.errors', ['name' => 'title'])
                    </div>

                    <div class="field">
                        <label for="schedule-due-on">{{ __('admin.vaccine_schedules.fields.due_on') }}</label>
                        <input
                            id="schedule-due-on"
                            type="date"
                            name="due_on"
                            value="{{ old('due_on', $today) }}"
                            class="input"
                            required
                        >
                        @include('partials.errors', ['name' => 'due_on'])
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">{{ __('admin.common.save') }}</button>
                </div>
            </form>
        </section>
    @endif

    <section class="card table-wrap">
        <h2>{{ __('admin.vaccine_schedules.list_title') }}</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.vaccine_schedules.fields.unit') }}</th>
                    <th>{{ __('admin.vaccine_schedules.fields.title') }}</th>
                    <th>{{ __('admin.vaccine_schedules.fields.item') }}</th>
                    <th>{{ __('admin.vaccine_schedules.fields.due_on') }}</th>
                    <th>{{ __('admin.vaccine_schedules.fields.status') }}</th>
                    @if ($canManage)
                        <th>{{ __('admin.common.actions') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($schedules as $schedule)
                    @php
                        $statusClass = match ($schedule->status->value) {
                            'done' => 'badge-success',
                            'skipped' => 'badge-muted',
                            default => 'badge-warning',
                        };
                    @endphp
                    <tr>
                        <td data-label="{{ __('admin.vaccine_schedules.fields.unit') }}">
                            @if ($schedule->livestockUnit)
                                <a href="{{ route('livestock-units.show', $schedule->livestockUnit) }}">
                                    {{ $schedule->livestockUnit->code }}
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('admin.vaccine_schedules.fields.title') }}">
                            {{ $schedule->title }}
                        </td>
                        <td data-label="{{ __('admin.vaccine_schedules.fields.item') }}">
                            {{ $schedule->item ? ($locale === 'bn' ? $schedule->item->name_bn : $schedule->item->name_en) : '—' }}
                        </td>
                        <td data-label="{{ __('admin.vaccine_schedules.fields.due_on') }}">
                            {{ $schedule->due_on?->format('d/m/Y') }}
                        </td>
                        <td data-label="{{ __('admin.vaccine_schedules.fields.status') }}">
                            <span class="badge {{ $statusClass }}">{{ $schedule->status->label() }}</span>
                        </td>
                        @if ($canManage)
                            <td data-label="{{ __('admin.common.actions') }}" class="row-actions">
                                @if ($schedule->status->value === 'pending')
                                    <form method="POST" action="{{ route('vaccine-schedules.status', $schedule) }}" class="inline-form">
                                        @csrf
                                        <input type="hidden" name="status" value="done">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            {{ __('admin.vaccine_schedules.fields.mark_done') }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('vaccine-schedules.status', $schedule) }}" class="inline-form">
                                        @csrf
                                        <input type="hidden" name="status" value="skipped">
                                        <button type="submit" class="btn btn-secondary btn-sm">
                                            {{ __('admin.vaccine_schedules.fields.mark_skipped') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $colspan }}" class="empty-cell">{{ __('admin.vaccine_schedules.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @include('partials.pagination', ['paginator' => $schedules])
@endsection
