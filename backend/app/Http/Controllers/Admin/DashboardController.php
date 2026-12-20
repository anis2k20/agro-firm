<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Reports\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();
        $canSeeMoney = $user->can('reports.profit');
        $role = $user->getRoleNames()->first();

        return Inertia::render('Dashboard/Index', [
            'title' => __('admin.dashboard.title'),
            'roleLabel' => $role !== null ? __('admin.roles.'.$role) : '-',
            'dashboard' => $this->dashboard->summary($canSeeMoney),
            'canSeeMoney' => $canSeeMoney,
            'labels' => $this->labels($canSeeMoney),
            'moduleLinks' => $this->moduleLinks($user),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function labels(bool $canSeeMoney): array
    {
        $cards = [
            'production_today' => __('admin.dashboard.cards.production_today'),
            'egg' => __('admin.dashboard.cards.egg'),
            'milk' => __('admin.dashboard.cards.milk'),
            'deaths_7_days' => __('admin.dashboard.cards.deaths_7_days'),
            'low_stock' => __('admin.dashboard.cards.low_stock'),
            'vaccines' => __('admin.dashboard.cards.vaccines'),
            'overdue' => __('admin.dashboard.cards.overdue'),
            'upcoming' => __('admin.dashboard.cards.upcoming'),
        ];
        $charts = [
            'title' => __('admin.dashboard.charts.title'),
            'period' => __('admin.dashboard.charts.period'),
            'last_6_months' => __('admin.dashboard.charts.last_6_months'),
            'last_12_months' => __('admin.dashboard.charts.last_12_months'),
            'production_trend' => __('admin.dashboard.charts.production_trend'),
            'production_series' => __('admin.dashboard.charts.production_series'),
            'production_hint' => __('admin.dashboard.charts.production_hint'),
            'chart_hint' => __('admin.dashboard.charts.chart_hint'),
        ];

        if ($canSeeMoney) {
            $cards = array_merge([
                'today_sales' => __('admin.dashboard.cards.today_sales'),
                'today_collections' => __('admin.dashboard.cards.today_collections'),
                'total_due' => __('admin.dashboard.cards.total_due'),
                'today_expenses' => __('admin.dashboard.cards.today_expenses'),
            ], $cards);

            $charts = array_merge([
                'monthly_income_expense' => __('admin.dashboard.charts.monthly_income_expense'),
                'income' => __('admin.dashboard.charts.income'),
                'expense' => __('admin.dashboard.charts.expense'),
                'financial_series' => __('admin.dashboard.charts.financial_series'),
                'profit_by_sector' => __('admin.dashboard.charts.profit_by_sector'),
                'profit' => __('admin.dashboard.charts.profit'),
                'profit_hint' => __('admin.dashboard.charts.profit_hint'),
                'expense_categories' => __('admin.dashboard.charts.expense_categories'),
                'expense_share' => __('admin.dashboard.charts.expense_share'),
                'expense_hint' => __('admin.dashboard.charts.expense_hint'),
            ], $charts);
        }

        return [
            'subtitle' => __('admin.dashboard.subtitle'),
            'welcome' => __('admin.dashboard.welcome', ['name' => ':name']),
            'role' => __('admin.dashboard.role', ['role' => ':role']),
            'modules' => __('admin.dashboard.modules'),
            'modules_hint' => __('admin.dashboard.modules_hint'),
            'cards_title' => __('admin.dashboard.cards_title'),
            'cards' => $cards,
            'reorder_level' => __('admin.dashboard.reorder_level', ['level' => ':level']),
            'vaccine_reminders' => __('admin.dashboard.vaccine_reminders'),
            'vaccine_hint' => __('admin.dashboard.vaccine_hint'),
            'no_vaccine_reminders' => __('admin.dashboard.no_vaccine_reminders'),
            'charts' => $charts,
        ];
    }

    /**
     * @return list<array{label: string, href: string}>
     */
    private function moduleLinks(User $user): array
    {
        $links = [];

        $map = [
            ['permission' => 'users.view', 'label' => 'users', 'route' => 'users.index'],
            ['permission' => 'species.view', 'label' => 'species', 'route' => 'species.index'],
            ['permission' => 'species.view', 'label' => 'breeds', 'route' => 'breeds.index'],
            ['permission' => 'species.view', 'label' => 'sheds', 'route' => 'sheds.index'],
            ['permission' => 'species.view', 'label' => 'ponds', 'route' => 'ponds.index'],
            ['permission' => 'species.view', 'label' => 'suppliers', 'route' => 'suppliers.index'],
            ['permission' => 'species.view', 'label' => 'items', 'route' => 'items.index'],
            ['permission' => 'species.view', 'label' => 'products', 'route' => 'products.index'],
            ['permission' => 'livestock_units.view', 'label' => 'livestock_units', 'route' => 'livestock-units.index'],
            ['permission' => 'feedings.view', 'label' => 'feedings', 'route' => 'feedings.index'],
            ['permission' => 'treatments.view', 'label' => 'treatments', 'route' => 'treatments.index'],
            ['permission' => 'treatments.view', 'label' => 'vaccine_schedules', 'route' => 'vaccine-schedules.index'],
            ['permission' => 'expenses.view', 'label' => 'expenses', 'route' => 'expenses.index'],
            ['permission' => 'water_logs.view', 'label' => 'water_logs', 'route' => 'water-logs.index'],
            ['permission' => 'customers.view', 'label' => 'customers', 'route' => 'customers.index'],
            ['permission' => 'sales.view', 'label' => 'sales', 'route' => 'sales.index'],
            ['permission' => 'reports.profit', 'label' => 'report_units', 'route' => 'reports.units'],
            ['permission' => 'reports.profit', 'label' => 'report_sectors', 'route' => 'reports.sectors'],
            ['permission' => 'reports.profit', 'label' => 'report_farm', 'route' => 'reports.farm'],
            ['permission' => 'reports.profit', 'label' => 'report_fcr', 'route' => 'reports.fcr'],
            ['permission' => 'reports.profit', 'label' => 'report_dues', 'route' => 'reports.dues'],
            ['permission' => 'reports.profit', 'label' => 'report_sales', 'route' => 'reports.sales'],
            ['permission' => 'reports.operational', 'label' => 'report_usage', 'route' => 'reports.usage'],
            ['permission' => 'reports.operational', 'label' => 'report_mortality', 'route' => 'reports.mortality'],
            ['permission' => 'reports.operational', 'label' => 'report_stock', 'route' => 'reports.stock'],
            ['permission' => 'settings.view', 'label' => 'settings', 'route' => 'settings.edit'],
            ['permission' => 'activity_log.view', 'label' => 'activity_log', 'route' => 'activity-log.index'],
        ];

        foreach ($map as $entry) {
            if (! $user->can($entry['permission'])) {
                continue;
            }

            $links[] = [
                'label' => __('admin.nav.'.$entry['label']),
                'href' => route($entry['route']),
            ];
        }

        return $links;
    }
}
