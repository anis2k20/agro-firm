<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\Accounting\ItemStockService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class StockController extends Controller
{
    public function __construct(private readonly ItemStockService $stock) {}

    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Item::class);

        $items = Item::query()
            ->orderBy('name_en')
            ->paginate(25)
            ->withQueryString();

        $canSeeCosts = $request->user()->can('reports.profit');
        $snapshots = $this->stock->snapshots($items->getCollection());
        $isBn = app()->getLocale() === 'bn';

        $labels = [
            'item' => __('admin.stock.fields.item'),
            'type' => __('admin.stock.fields.type'),
            'unit' => __('admin.stock.fields.unit'),
            'quantity' => __('admin.stock.fields.quantity'),
            'reorder_level' => __('admin.stock.fields.reorder_level'),
            'status' => __('admin.stock.fields.status'),
            'low_stock' => __('admin.stock.low_stock'),
            'in_stock' => __('admin.stock.in_stock'),
            'empty' => __('admin.stock.empty'),
            'previous' => __('admin.common.previous'),
            'next' => __('admin.common.next'),
        ];

        if ($canSeeCosts) {
            $labels['average_cost'] = __('admin.stock.fields.average_cost');
        }

        return Inertia::render('Stock/Index', [
            'title' => __('admin.stock.title'),
            'hint' => __('admin.purchases.create_hint'),
            'records' => $items->through(function (Item $item) use ($snapshots, $canSeeCosts, $isBn): array {
                $snapshot = $snapshots[(int) $item->getKey()] ?? [
                    'quantity' => '0.000',
                    'average_cost' => '0.0000',
                    'is_low' => true,
                ];

                $row = [
                    'id' => $item->id,
                    'name' => $isBn ? $item->name_bn : $item->name_en,
                    'type_label' => $item->type->label(),
                    'unit_label' => $item->unit->label(),
                    'quantity' => $snapshot['quantity'],
                    'reorder_level' => $item->reorder_level,
                    'is_low' => $snapshot['is_low'],
                ];

                if ($canSeeCosts) {
                    $row['average_cost'] = $snapshot['average_cost'];
                }

                return $row;
            }),
            'can' => [
                'see_costs' => $canSeeCosts,
            ],
            'labels' => $labels,
        ]);
    }
}
