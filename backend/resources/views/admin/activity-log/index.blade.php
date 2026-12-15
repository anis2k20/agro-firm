@extends('layouts.app')

@section('title', __('admin.activity_log.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.activity_log.title') }}</h1>
        </div>
    </div>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.activity_log.date') }}</th>
                    <th>{{ __('admin.activity_log.event') }}</th>
                    <th>{{ __('admin.activity_log.actor') }}</th>
                    <th>{{ __('admin.activity_log.subject') }}</th>
                    <th>{{ __('admin.activity_log.ip') }}</th>
                    <th>{{ __('admin.activity_log.changes') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activities as $activity)
                    <tr>
                        <td data-label="{{ __('admin.activity_log.date') }}">
                            {{ $activity->created_at?->format('d/m/Y H:i') }}
                        </td>
                        <td data-label="{{ __('admin.activity_log.event') }}">
                            <code>{{ $activity->event }}</code>
                        </td>
                        <td data-label="{{ __('admin.activity_log.actor') }}">
                            {{ $activity->causer?->name ?? __('admin.activity_log.system') }}
                        </td>
                        <td data-label="{{ __('admin.activity_log.subject') }}">
                            @if ($activity->subject_type)
                                {{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="{{ __('admin.activity_log.ip') }}">
                            {{ $activity->ip_address ?? '—' }}
                        </td>
                        <td data-label="{{ __('admin.activity_log.changes') }}">
                            <details>
                                <summary>{{ __('admin.activity_log.changes') }}</summary>
                                @if (! empty($activity->old_values))
                                    <strong>{{ __('admin.activity_log.old') }}</strong>
                                    <pre>{{ json_encode($activity->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                @endif
                                @if (! empty($activity->new_values))
                                    <strong>{{ __('admin.activity_log.new') }}</strong>
                                    <pre>{{ json_encode($activity->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                @endif
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-cell">{{ __('admin.activity_log.no_entries') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $activities])
@endsection
