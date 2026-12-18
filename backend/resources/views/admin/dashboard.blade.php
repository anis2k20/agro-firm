@extends('layouts.app')

@section('title', __('admin.dashboard.title'))

@section('content')
    @php
        $cards = $dashboard['cards'];
        $charts = $dashboard['charts'];
        $vaccineReminders = $dashboard['vaccine_reminders'];
    @endphp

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

    <section class="dashboard-stats" aria-label="{{ __('admin.dashboard.cards_title') }}">
        @if ($canSeeMoney)
            <article class="card stat-card">
                <span class="stat-label">{{ __('admin.dashboard.cards.today_sales') }}</span>
                <strong class="stat-value">{{ $cards['today_sales'] }}</strong>
            </article>
            <article class="card stat-card">
                <span class="stat-label">{{ __('admin.dashboard.cards.today_collections') }}</span>
                <strong class="stat-value">{{ $cards['today_collections'] }}</strong>
            </article>
            <article class="card stat-card">
                <span class="stat-label">{{ __('admin.dashboard.cards.total_due') }}</span>
                <strong class="stat-value">{{ $cards['total_due'] }}</strong>
            </article>
            <article class="card stat-card">
                <span class="stat-label">{{ __('admin.dashboard.cards.today_expenses') }}</span>
                <strong class="stat-value">{{ $cards['today_expenses'] }}</strong>
            </article>
        @endif

        <article class="card stat-card">
            <span class="stat-label">{{ __('admin.dashboard.cards.production_today') }}</span>
            <div class="stat-pairs">
                <span>
                    <span class="muted">{{ __('admin.dashboard.cards.egg') }}</span>
                    <strong class="stat-subvalue">{{ $cards['production_today']['egg'] }}</strong>
                </span>
                <span>
                    <span class="muted">{{ __('admin.dashboard.cards.milk') }}</span>
                    <strong class="stat-subvalue">{{ $cards['production_today']['milk'] }}</strong>
                </span>
            </div>
        </article>

        <article class="card stat-card">
            <span class="stat-label">{{ __('admin.dashboard.cards.deaths_7_days') }}</span>
            <strong class="stat-value">{{ $cards['deaths_7_days'] }}</strong>
        </article>

        <article class="card stat-card">
            <span class="stat-label">{{ __('admin.dashboard.cards.low_stock') }}</span>
            <strong class="stat-value">{{ $cards['low_stock']['count'] }}</strong>
            @if ($cards['low_stock']['items'] !== [])
                <ul class="stat-list">
                    @foreach ($cards['low_stock']['items'] as $item)
                        <li>
                            {{ $item['name'] }} — {{ $item['quantity'] }} {{ $item['unit_label'] }}
                            ({{ __('admin.dashboard.reorder_level', ['level' => $item['reorder_level']]) }})
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>

        <article class="card stat-card">
            <span class="stat-label">{{ __('admin.dashboard.cards.vaccines') }}</span>
            <div class="stat-pairs">
                <span>
                    <span class="muted">{{ __('admin.dashboard.cards.overdue') }}</span>
                    <strong class="stat-subvalue">{{ $cards['vaccines']['overdue'] }}</strong>
                </span>
                <span>
                    <span class="muted">{{ __('admin.dashboard.cards.upcoming') }}</span>
                    <strong class="stat-subvalue">{{ $cards['vaccines']['upcoming'] }}</strong>
                </span>
            </div>
        </article>
    </section>

    <section class="card">
        <h2>{{ __('admin.dashboard.vaccine_reminders') }}</h2>
        @if ($vaccineReminders === [])
            <p class="muted">{{ __('admin.dashboard.no_vaccine_reminders') }}</p>
        @else
            <ul class="reminder-list">
                @foreach ($vaccineReminders as $reminder)
                    <li>
                        <span class="badge {{ $reminder['status'] === 'overdue' ? 'badge-warning' : 'badge-muted' }}">
                            {{ __('admin.dashboard.cards.'.$reminder['status']) }}
                        </span>
                        <span>{{ $reminder['title'] }} — {{ $reminder['unit_code'] }} — {{ $reminder['due_on'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="dashboard-charts">
        <h2>{{ __('admin.dashboard.charts.title') }}</h2>
        <div class="chart-grid">
            @if ($canSeeMoney)
                <article class="card chart-card">
                    <h3>{{ __('admin.dashboard.charts.monthly_income_expense') }}</h3>
                    <div class="chart-wrap">
                        <canvas
                            id="dashboard-chart-monthly"
                            data-chart="monthly_income_expense"
                            data-series-income="{{ __('admin.dashboard.charts.income') }}"
                            data-series-expense="{{ __('admin.dashboard.charts.expense') }}"
                            role="img"
                            aria-label="{{ __('admin.dashboard.charts.monthly_income_expense') }}"
                        ></canvas>
                    </div>
                </article>
                <article class="card chart-card">
                    <h3>{{ __('admin.dashboard.charts.profit_by_sector') }}</h3>
                    <div class="chart-wrap">
                        <canvas
                            id="dashboard-chart-profit-sector"
                            data-chart="profit_by_sector"
                            data-dataset-label="{{ __('admin.dashboard.charts.profit') }}"
                            role="img"
                            aria-label="{{ __('admin.dashboard.charts.profit_by_sector') }}"
                        ></canvas>
                    </div>
                </article>
                <article class="card chart-card">
                    <h3>{{ __('admin.dashboard.charts.expense_categories') }}</h3>
                    <div class="chart-wrap">
                        <canvas
                            id="dashboard-chart-expense-categories"
                            data-chart="expense_categories"
                            data-dataset-label="{{ __('admin.dashboard.charts.expense_share') }}"
                            role="img"
                            aria-label="{{ __('admin.dashboard.charts.expense_categories') }}"
                        ></canvas>
                    </div>
                </article>
            @endif
            <article class="card chart-card">
                <h3>{{ __('admin.dashboard.charts.production_trend') }}</h3>
                <div class="chart-wrap">
                    <canvas
                        id="dashboard-chart-production"
                        data-chart="production_trend"
                        role="img"
                        aria-label="{{ __('admin.dashboard.charts.production_trend') }}"
                    ></canvas>
                </div>
            </article>
        </div>
    </section>

    <script type="application/json" id="dashboard-chart-data">@json($charts)</script>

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

@push('scripts')
    <script src="{{ asset('js/chart.umd.min.js') }}" defer></script>
@endpush
