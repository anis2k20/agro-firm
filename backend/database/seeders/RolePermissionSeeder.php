<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const MASTER_DATA_MODULES = [
        'species',
        'breeds',
        'sheds',
        'ponds',
        'suppliers',
        'items',
        'products',
    ];

    /**
     * @var list<string>
     */
    private const PERMISSIONS = [
        'users.view',
        'users.create',
        'users.update',
        'users.delete',
        'settings.view',
        'settings.update',
        'activity_log.view',
        'livestock_units.view',
        'livestock_units.manage',
        'livestock_events.death',
        'livestock_events.weight',
        'stock.view',
        'stock.adjust',
        'purchases.view',
        'purchases.manage',
        'feedings.view',
        'feedings.manage',
        'treatments.view',
        'treatments.manage',
        'productions.view',
        'productions.manage',
        'water_logs.view',
        'water_logs.manage',
        'expenses.view',
        'expenses.manage',
        'customers.view',
        'customers.manage',
        'customers.credit_limit',
        'sales.view',
        'sales.create',
        'sales.print',
        'sales.cancel',
        'dues.collect',
        'returns.create',
        'rows.void',
        'vouchers.view',
        'vouchers.issue',
        'vouchers.redeem',
        'withdrawal.override',
        'ledger.adjust',
        'reports.operational',
        'reports.profit',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allPermissions = [];

        foreach (self::MASTER_DATA_MODULES as $module) {
            foreach (['view', 'create', 'update', 'delete'] as $action) {
                $allPermissions[] = "{$module}.{$action}";
            }
        }

        $allPermissions = array_values(array_unique(array_merge(self::PERMISSIONS, $allPermissions)));

        foreach ($allPermissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $masterDataView = array_map(
            static fn (string $module): string => "{$module}.view",
            self::MASTER_DATA_MODULES,
        );

        $rolePermissions = [
            'owner' => $allPermissions,
            'manager' => array_values(array_diff($allPermissions, [
                'users.view',
                'users.create',
                'users.update',
                'users.delete',
                'settings.view',
                'settings.update',
                'activity_log.view',
                'customers.credit_limit',
                'ledger.adjust',
            ])),
            'cashier' => array_merge($masterDataView, [
                'livestock_units.view',
                'stock.view',
                'customers.view',
                'customers.manage',
                'sales.view',
                'sales.create',
                'sales.print',
                'dues.collect',
                'vouchers.redeem',
            ]),
            'worker' => array_merge($masterDataView, [
                'livestock_units.view',
                'livestock_events.death',
                'livestock_events.weight',
                'stock.view',
                'feedings.view',
                'feedings.manage',
                'treatments.view',
                'treatments.manage',
                'productions.view',
                'productions.manage',
                'water_logs.view',
                'water_logs.manage',
            ]),
        ];

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
