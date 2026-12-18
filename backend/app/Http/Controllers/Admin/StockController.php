<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Services\Accounting\ItemStockService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __construct(private readonly ItemStockService $stock) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Item::class);

        $items = Item::query()
            ->orderBy('name_en')
            ->paginate(25)
            ->withQueryString();

        $canSeeCosts = $request->user()->can('reports.profit');
        $snapshots = $this->stock->snapshots($items->getCollection());

        if (! $canSeeCosts) {
            foreach ($snapshots as $itemId => $snapshot) {
                unset($snapshots[$itemId]['average_cost']);
            }
        }

        return view('admin.stock.index', [
            'items' => $items,
            'snapshots' => $snapshots,
            'canSeeCosts' => $canSeeCosts,
        ]);
    }
}
