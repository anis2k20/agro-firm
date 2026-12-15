@extends('layouts.app')

@section('title', __('admin.dashboard.title'))

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ __('admin.dashboard.title') }}</h1>
            <p class="muted">{{ __('admin.dashboard.subtitle') }}</p>
        </div>
    </div>

    <section class="card">
        <h2>{{ __('admin.dashboard.welcome', ['name' => $user->name]) }}</h2>
        <p class="muted">
            {{ __('admin.dashboard.role', ['role' => $role ? __('admin.roles.'.$role) : '-']) }}
        </p>
    </section>

    <section class="card">
        <h2>{{ __('admin.dashboard.modules') }}</h2>
        <div class="module-grid">
            @can('users.view')
                <a class="module-link" href="{{ route('users.index') }}">{{ __('admin.nav.users') }}</a>
            @endcan
            @can('settings.view')
                <a class="module-link" href="{{ route('settings.edit') }}">{{ __('admin.nav.settings') }}</a>
            @endcan
            @can('activity_log.view')
                <a class="module-link" href="{{ route('activity-log.index') }}">{{ __('admin.nav.activity_log') }}</a>
            @endcan
        </div>
    </section>
@endsection
