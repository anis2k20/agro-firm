@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $title }}</h1>
        </div>
        @if ($canCreate)
            <a href="{{ route($routePrefix.'.create') }}" class="btn btn-primary">
                {{ __('admin.master.new') }}
            </a>
        @endif
    </div>

    <form method="GET" action="{{ route($routePrefix.'.index') }}" class="filter-bar" role="search">
        <input
            type="search"
            name="q"
            value="{{ $search }}"
            class="input"
            maxlength="100"
            placeholder="{{ __('admin.common.search') }}"
            aria-label="{{ __('admin.common.search') }}"
        >
        <button type="submit" class="btn btn-secondary">{{ __('admin.common.search') }}</button>
    </form>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th>{{ $column['label'] }}</th>
                    @endforeach
                    @if ($canEdit || $canDelete)
                        <th>{{ __('admin.common.actions') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    <tr>
                        @foreach ($columns as $column)
                            @php($value = data_get($record, $column['key']))
                            <td data-label="{{ $column['label'] }}">
                                @if ($column['type'] === 'bool')
                                    <span class="badge {{ $value ? 'badge-success' : 'badge-muted' }}">
                                        {{ $value ? __('admin.common.active') : __('admin.common.inactive') }}
                                    </span>
                                @elseif ($column['type'] === 'enum')
                                    {{ $value ? __('admin.enums.'.($value instanceof \BackedEnum ? $value->value : $value)) : '—' }}
                                @else
                                    {{ filled($value) ? $value : '—' }}
                                @endif
                            </td>
                        @endforeach
                        @if ($canEdit || $canDelete)
                            <td data-label="{{ __('admin.common.actions') }}" class="row-actions">
                                @if ($canEdit)
                                    <a href="{{ route($routePrefix.'.edit', $record) }}" class="btn btn-secondary btn-sm">
                                        {{ __('admin.common.edit') }}
                                    </a>
                                @endif
                                @if ($canDelete)
                                    <form
                                        method="POST"
                                        action="{{ route($routePrefix.'.destroy', $record) }}"
                                        data-confirm="{{ __('admin.master.confirm_delete') }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            {{ __('admin.common.delete') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td
                            colspan="{{ count($columns) + (($canEdit || $canDelete) ? 1 : 0) }}"
                            class="empty-cell"
                        >
                            {{ __('admin.common.no_records') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $records])
@endsection
