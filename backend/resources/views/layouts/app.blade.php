<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#F8FAF5">
        <title>@yield('title', __('admin.nav.dashboard')) — {{ \App\Models\Setting::value('farm_name', config('app.name')) }}</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}">
        <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    </head>
    <body>
        @php
            $currentUser = auth()->user();
            $currentRole = $currentUser?->getRoleNames()->first();
        @endphp
        <div class="app-shell">
            <div class="sidebar-backdrop" data-sidebar-close hidden></div>

            <aside id="sidebar" class="sidebar" aria-label="{{ __('admin.nav.menu') }}">
                <div class="sidebar-brand">
                    <img src="{{ asset('favicon.ico') }}" alt="" width="28" height="28">
                    <span>{{ \App\Models\Setting::value('farm_name', config('app.name')) }}</span>
                </div>

                <nav class="sidebar-nav">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                        {{ __('admin.nav.dashboard') }}
                    </a>
                    @can('species.view')
                        <p class="nav-heading">{{ __('admin.nav.master_data') }}</p>
                        @foreach (['species', 'breeds', 'sheds', 'ponds', 'suppliers', 'items', 'products'] as $masterModule)
                            @can($masterModule.'.view')
                                <a
                                    href="{{ route($masterModule.'.index') }}"
                                    class="nav-link {{ request()->routeIs($masterModule.'.*') ? 'is-active' : '' }}"
                                >
                                    {{ __('admin.nav.'.$masterModule) }}
                                </a>
                            @endcan
                        @endforeach
                    @endcan
                    @can('livestock_units.view')
                        <p class="nav-heading">{{ __('admin.nav.livestock') }}</p>
                        <a
                            href="{{ route('livestock-units.index') }}"
                            class="nav-link {{ request()->routeIs('livestock-units.*') ? 'is-active' : '' }}"
                        >
                            {{ __('admin.nav.livestock_units') }}
                        </a>
                    @endcan
                    @canany(['feedings.view', 'treatments.view', 'productions.view', 'expenses.view', 'water_logs.view'])
                        <p class="nav-heading">{{ __('admin.nav.daily_entry') }}</p>
                        @can('feedings.view')
                            <a
                                href="{{ route('feedings.index') }}"
                                class="nav-link {{ request()->routeIs('feedings.*') ? 'is-active' : '' }}"
                            >
                                {{ __('admin.nav.feedings') }}
                            </a>
                        @endcan
                        @can('treatments.view')
                            <a
                                href="{{ route('treatments.index') }}"
                                class="nav-link {{ request()->routeIs('treatments.*') ? 'is-active' : '' }}"
                            >
                                {{ __('admin.nav.treatments') }}
                            </a>
                            <a
                                href="{{ route('vaccine-schedules.index') }}"
                                class="nav-link {{ request()->routeIs('vaccine-schedules.*') ? 'is-active' : '' }}"
                            >
                                {{ __('admin.nav.vaccine_schedules') }}
                            </a>
                        @endcan
                        @can('expenses.view')
                            <a
                                href="{{ route('expenses.index') }}"
                                class="nav-link {{ request()->routeIs('expenses.*') ? 'is-active' : '' }}"
                            >
                                {{ __('admin.nav.expenses') }}
                            </a>
                        @endcan
                        @can('productions.view')
                            <a
                                href="{{ route('productions.index') }}"
                                class="nav-link {{ request()->routeIs('productions.*') ? 'is-active' : '' }}"
                            >
                                {{ __('admin.nav.productions') }}
                            </a>
                        @endcan
                        @can('water_logs.view')
                            <a
                                href="{{ route('water-logs.index') }}"
                                class="nav-link {{ request()->routeIs('water-logs.*') ? 'is-active' : '' }}"
                            >
                                {{ __('admin.nav.water_logs') }}
                            </a>
                        @endcan
                    @endcanany
                    @can('stock.view')
                        <p class="nav-heading">{{ __('admin.nav.stock') }}</p>
                        <a href="{{ route('stock.index') }}" class="nav-link {{ request()->routeIs('stock.*') ? 'is-active' : '' }}">
                            {{ __('admin.nav.stock_overview') }}
                        </a>
                        @can('purchases.view')
                            <a href="{{ route('purchases.index') }}" class="nav-link {{ request()->routeIs('purchases.*') ? 'is-active' : '' }}">
                                {{ __('admin.nav.purchases') }}
                            </a>
                        @endcan
                    @endcan
                    @canany(['customers.view', 'sales.view', 'vouchers.view'])
                        <p class="nav-heading">{{ __('admin.nav.sales_customers') }}</p>
                        @can('customers.view')
                            <a href="{{ route('customers.index') }}" class="nav-link {{ request()->routeIs('customers.*') ? 'is-active' : '' }}">
                                {{ __('admin.nav.customers') }}
                            </a>
                        @endcan
                        @can('sales.view')
                            <a href="{{ route('sales.index') }}" class="nav-link {{ request()->routeIs('sales.*') ? 'is-active' : '' }}">
                                {{ __('admin.nav.sales') }}
                            </a>
                        @endcan
                        @can('vouchers.view')
                            <a href="{{ route('vouchers.index') }}" class="nav-link {{ request()->routeIs('vouchers.*') ? 'is-active' : '' }}">
                                {{ __('admin.nav.vouchers') }}
                            </a>
                        @endcan
                    @endcanany
                    @canany(['reports.profit', 'reports.operational'])
                        <p class="nav-heading">{{ __('admin.nav.reports') }}</p>
                        @can('reports.profit')
                            <a href="{{ route('reports.units') }}" class="nav-link {{ request()->routeIs('reports.units') ? 'is-active' : '' }}">
                                {{ __('admin.nav.report_units') }}
                            </a>
                            <a href="{{ route('reports.sectors') }}" class="nav-link {{ request()->routeIs('reports.sectors') ? 'is-active' : '' }}">
                                {{ __('admin.nav.report_sectors') }}
                            </a>
                            <a href="{{ route('reports.farm') }}" class="nav-link {{ request()->routeIs('reports.farm') ? 'is-active' : '' }}">
                                {{ __('admin.nav.report_farm') }}
                            </a>
                            <a href="{{ route('reports.fcr') }}" class="nav-link {{ request()->routeIs('reports.fcr') ? 'is-active' : '' }}">
                                {{ __('admin.nav.report_fcr') }}
                            </a>
                            <a href="{{ route('reports.dues') }}" class="nav-link {{ request()->routeIs('reports.dues') ? 'is-active' : '' }}">
                                {{ __('admin.nav.report_dues') }}
                            </a>
                            <a href="{{ route('reports.sales') }}" class="nav-link {{ request()->routeIs('reports.sales') ? 'is-active' : '' }}">
                                {{ __('admin.nav.report_sales') }}
                            </a>
                        @endcan
                        @can('reports.operational')
                            <a href="{{ route('reports.usage') }}" class="nav-link {{ request()->routeIs('reports.usage') ? 'is-active' : '' }}">
                                {{ __('admin.nav.report_usage') }}
                            </a>
                            <a href="{{ route('reports.mortality') }}" class="nav-link {{ request()->routeIs('reports.mortality') ? 'is-active' : '' }}">
                                {{ __('admin.nav.report_mortality') }}
                            </a>
                            <a href="{{ route('reports.stock') }}" class="nav-link {{ request()->routeIs('reports.stock') ? 'is-active' : '' }}">
                                {{ __('admin.nav.report_stock') }}
                            </a>
                        @endcan
                    @endcanany
                    @can('users.view')
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}">
                            {{ __('admin.nav.users') }}
                        </a>
                    @endcan
                    @can('settings.view')
                        <a href="{{ route('settings.edit') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}">
                            {{ __('admin.nav.settings') }}
                        </a>
                    @endcan
                    @can('activity_log.view')
                        <a href="{{ route('activity-log.index') }}" class="nav-link {{ request()->routeIs('activity-log.*') ? 'is-active' : '' }}">
                            {{ __('admin.nav.activity_log') }}
                        </a>
                    @endcan
                </nav>

                <div class="sidebar-footer">
                    <div class="user-meta">
                        <strong>{{ $currentUser?->name }}</strong>
                        <span>{{ $currentRole ? __('admin.roles.'.$currentRole) : '' }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-block">{{ __('admin.common.logout') }}</button>
                    </form>
                </div>
            </aside>

            <div class="app-main">
                <header class="topbar">
                    <button
                        type="button"
                        class="icon-btn"
                        id="sidebar-toggle"
                        aria-controls="sidebar"
                        aria-expanded="false"
                        aria-label="{{ __('admin.nav.open_menu') }}"
                    >
                        <span aria-hidden="true">☰</span>
                    </button>

                    <div class="topbar-actions">
                        <div class="language-switch" role="group" aria-label="{{ __('admin.common.language') }}">
                            <form method="POST" action="{{ route('locale.update') }}">
                                @csrf
                                <input type="hidden" name="locale" value="en">
                                <button type="submit" class="lang-btn {{ app()->getLocale() === 'en' ? 'is-active' : '' }}">
                                    EN
                                </button>
                            </form>
                            <form method="POST" action="{{ route('locale.update') }}">
                                @csrf
                                <input type="hidden" name="locale" value="bn">
                                <button type="submit" class="lang-btn {{ app()->getLocale() === 'bn' ? 'is-active' : '' }}">
                                    বাংলা
                                </button>
                            </form>
                        </div>
                        <button type="button" class="icon-btn" id="theme-toggle" aria-label="Theme">
                            <span aria-hidden="true">◐</span>
                        </button>
                    </div>
                </header>

                <main class="page-content">
                    @if (session('status'))
                        <div class="alert alert-success" role="status">{{ session('status') }}</div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-error" role="alert">{{ session('error') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-error" role="alert">
                            {{ __('admin.common.errors_summary') }}
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>
        </div>
        @stack('scripts')
        <script src="{{ asset('js/admin.js') }}" defer></script>
    </body>
</html>
