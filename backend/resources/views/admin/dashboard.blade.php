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
            @can('species.view')
                <a class="module-link" href="{{ route('species.index') }}">{{ __('admin.nav.species') }}</a>
                <a class="module-link" href="{{ route('breeds.index') }}">{{ __('admin.nav.breeds') }}</a>
                <a class="module-link" href="{{ route('sheds.index') }}">{{ __('admin.nav.sheds') }}</a>
                <a class="module-link" href="{{ route('ponds.index') }}">{{ __('admin.nav.ponds') }}</a>
                <a class="module-link" href="{{ route('suppliers.index') }}">{{ __('admin.nav.suppliers') }}</a>
                <a class="module-link" href="{{ route('items.index') }}">{{ __('admin.nav.items') }}</a>
                <a class="module-link" href="{{ route('products.index') }}">{{ __('admin.nav.products') }}</a>
            @endcan
            @can('livestock_units.view')
                <a class="module-link" href="{{ route('livestock-units.index') }}">{{ __('admin.nav.livestock_units') }}</a>
            @endcan
            @can('feedings.view')
                <a class="module-link" href="{{ route('feedings.index') }}">{{ __('admin.nav.feedings') }}</a>
            @endcan
            @can('treatments.view')
                <a class="module-link" href="{{ route('treatments.index') }}">{{ __('admin.nav.treatments') }}</a>
                <a class="module-link" href="{{ route('vaccine-schedules.index') }}">{{ __('admin.nav.vaccine_schedules') }}</a>
            @endcan
            @can('expenses.view')
                <a class="module-link" href="{{ route('expenses.index') }}">{{ __('admin.nav.expenses') }}</a>
            @endcan
            @can('water_logs.view')
                <a class="module-link" href="{{ route('water-logs.index') }}">{{ __('admin.nav.water_logs') }}</a>
            @endcan
            @can('customers.view')
                <a class="module-link" href="{{ route('customers.index') }}">{{ __('admin.nav.customers') }}</a>
            @endcan
            @can('sales.view')
                <a class="module-link" href="{{ route('sales.index') }}">{{ __('admin.nav.sales') }}</a>
            @endcan
            @can('reports.profit')
                <a class="module-link" href="{{ route('reports.units') }}">{{ __('admin.nav.report_units') }}</a>
                <a class="module-link" href="{{ route('reports.sectors') }}">{{ __('admin.nav.report_sectors') }}</a>
                <a class="module-link" href="{{ route('reports.farm') }}">{{ __('admin.nav.report_farm') }}</a>
                <a class="module-link" href="{{ route('reports.fcr') }}">{{ __('admin.nav.report_fcr') }}</a>
                <a class="module-link" href="{{ route('reports.dues') }}">{{ __('admin.nav.report_dues') }}</a>
                <a class="module-link" href="{{ route('reports.sales') }}">{{ __('admin.nav.report_sales') }}</a>
            @endcan
            @can('reports.operational')
                <a class="module-link" href="{{ route('reports.usage') }}">{{ __('admin.nav.report_usage') }}</a>
                <a class="module-link" href="{{ route('reports.mortality') }}">{{ __('admin.nav.report_mortality') }}</a>
                <a class="module-link" href="{{ route('reports.stock') }}">{{ __('admin.nav.report_stock') }}</a>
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
