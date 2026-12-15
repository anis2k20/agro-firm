@extends('layouts.app')

@section('title', __('admin.users.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.users.title') }}</h1>
        </div>
        @can('users.create')
            <a href="{{ route('users.create') }}" class="btn btn-primary">{{ __('admin.users.new') }}</a>
        @endcan
    </div>

    <div class="card table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>{{ __('admin.users.name') }}</th>
                    <th>{{ __('admin.users.email') }}</th>
                    <th>{{ __('admin.users.role') }}</th>
                    <th>{{ __('admin.users.locale') }}</th>
                    <th>{{ __('admin.common.status') }}</th>
                    <th>{{ __('admin.common.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td data-label="{{ __('admin.users.name') }}">{{ $user->name }}</td>
                        <td data-label="{{ __('admin.users.email') }}">{{ $user->email }}</td>
                        <td data-label="{{ __('admin.users.role') }}">
                            {{ $user->getRoleNames()->map(fn ($role) => __('admin.roles.'.$role))->join(', ') }}
                        </td>
                        <td data-label="{{ __('admin.users.locale') }}">{{ strtoupper($user->locale) }}</td>
                        <td data-label="{{ __('admin.common.status') }}">
                            <span class="badge {{ $user->is_active ? 'badge-success' : 'badge-muted' }}">
                                {{ $user->is_active ? __('admin.common.active') : __('admin.common.inactive') }}
                            </span>
                        </td>
                        <td data-label="{{ __('admin.common.actions') }}" class="row-actions">
                            @can('users.update')
                                <a href="{{ route('users.edit', $user) }}" class="btn btn-secondary btn-sm">
                                    {{ __('admin.common.edit') }}
                                </a>
                            @endcan
                            @can('users.delete')
                                @if (auth()->id() !== $user->id)
                                    <form
                                        method="POST"
                                        action="{{ route('users.destroy', $user) }}"
                                        data-confirm="{{ __('admin.common.confirm_delete') }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            {{ __('admin.common.delete') }}
                                        </button>
                                    </form>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-cell">{{ __('admin.common.no_records') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $users])
@endsection
