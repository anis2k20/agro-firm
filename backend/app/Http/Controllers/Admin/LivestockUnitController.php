<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Livestock\CloseLivestockUnit;
use App\Actions\Livestock\CreateLivestockUnit;
use App\Actions\Livestock\RecordUnitEvent;
use App\Actions\Livestock\VoidUnitEvent;
use App\Enums\LivestockStatus;
use App\Enums\Sex;
use App\Enums\SpeciesCategory;
use App\Enums\TrackingMode;
use App\Enums\UnitEventType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CloseLivestockUnitRequest;
use App\Http\Requests\Admin\StoreLivestockUnitRequest;
use App\Http\Requests\Admin\StoreUnitEventRequest;
use App\Http\Requests\Admin\VoidUnitEventRequest;
use App\Models\Breed;
use App\Models\LivestockUnit;
use App\Models\Pond;
use App\Models\Shed;
use App\Models\Species;
use App\Models\Supplier;
use App\Models\UnitEvent;
use App\Models\User;
use App\Services\Accounting\UnitCostService;
use App\Services\Accounting\UnitQuantityService;
use App\Services\Livestock\UnitAgeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LivestockUnitController extends Controller
{
    public function __construct(
        private readonly UnitQuantityService $quantity,
        private readonly UnitAgeService $age,
        private readonly UnitCostService $unitCosts,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', LivestockUnit::class);

        $sector = (string) $request->query('sector', '');
        if (! in_array($sector, array_column(SpeciesCategory::cases(), 'value'), true)) {
            $sector = '';
        }

        $status = (string) $request->query('status', '');
        if (! in_array($status, array_column(LivestockStatus::cases(), 'value'), true)) {
            $status = '';
        }

        $speciesId = filter_var($request->query('species_id'), FILTER_VALIDATE_INT);
        $speciesId = $speciesId === false ? null : $speciesId;

        $query = LivestockUnit::query()
            ->with([
                'species',
                'breed',
                'shed',
                'pond',
                'events' => fn ($query) => $query->active()->select(['id', 'livestock_unit_id', 'type', 'quantity', 'voided_at']),
            ])
            ->orderByDesc('started_on')
            ->orderByDesc('id');

        if ($sector !== '') {
            $query->whereHas('species', fn ($builder) => $builder->where('category', $sector));
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($speciesId !== null && $speciesId > 0) {
            $query->where('species_id', $speciesId);
        }

        $units = $query->paginate(15)->withQueryString();

        $quantities = [];
        foreach ($units as $unit) {
            $quantities[$unit->getKey()] = $this->quantity->currentQuantityFromEvents($unit->events);
        }

        return view('admin.livestock.units.index', [
            'units' => $units,
            'quantities' => $quantities,
            'filters' => [
                'sector' => $sector,
                'status' => $status,
                'species_id' => $speciesId,
            ],
            'sectorOptions' => SpeciesCategory::options(),
            'statusOptions' => LivestockStatus::options(),
            'speciesOptions' => $this->speciesOptions(),
            'canManage' => $request->user()->can('livestock_units.manage'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', LivestockUnit::class);

        return view('admin.livestock.units.create', [
            'trackingModeOptions' => TrackingMode::options(),
            'speciesOptions' => $this->speciesOptions(),
            'breedOptions' => $this->breedOptions(),
            'shedOptions' => Shed::query()->orderBy('name')->pluck('name', 'id')->all(),
            'pondOptions' => Pond::query()->orderBy('name')->pluck('name', 'id')->all(),
            'damOptions' => LivestockUnit::query()
                ->orderBy('code')
                ->pluck('code', 'id')
                ->all(),
            'sexOptions' => Sex::options(),
            'today' => now()->toDateString(),
            'defaults' => [
                'tracking_mode' => TrackingMode::Batch->value,
                'started_on' => now()->toDateString(),
            ],
        ]);
    }

    public function store(StoreLivestockUnitRequest $request, CreateLivestockUnit $action): RedirectResponse
    {
        $this->authorize('create', LivestockUnit::class);

        $unit = $action->handle($request->validated());

        return redirect()
            ->route('livestock-units.show', $unit)
            ->with('status', __('admin.messages.unit_created'));
    }

    public function show(LivestockUnit $livestockUnit, Request $request): View
    {
        $this->authorize('view', $livestockUnit);

        $user = $request->user();
        $allowedEventTypes = $this->allowedEventTypes($user);
        $canManage = $user->can('livestock_units.manage');
        $canSeeCosts = $user->can('reports.profit');
        $canSeeFeedings = $user->can('feedings.view');
        $canSeeTreatments = $user->can('treatments.view');
        $canSeeProductions = $user->can('productions.view');

        $eventColumns = [
            'id', 'livestock_unit_id', 'type', 'occurred_on', 'quantity', 'weight_kg',
            'from_shed_id', 'to_shed_id', 'from_pond_id', 'to_pond_id', 'cause',
            'sale_item_id', 'notes', 'voided_at', 'void_reason', 'voided_by', 'created_by',
        ];
        $eventRelations = ['fromShed', 'toShed', 'fromPond', 'toPond', 'voider'];

        if ($canSeeCosts) {
            $eventColumns[] = 'amount';
            $eventColumns[] = 'transport_cost';
            $eventColumns[] = 'supplier_id';
            $eventRelations[] = 'supplier';
        }

        $livestockUnit->load([
            'species',
            'breed',
            'shed',
            'pond',
            'dam',
            'stockings.species',
            'offspring',
            'events' => fn ($query) => $query
                ->select($eventColumns)
                ->with($eventRelations)
                ->orderByDesc('occurred_on')
                ->orderByDesc('id'),
        ]);

        $feedings = collect();
        if ($canSeeFeedings) {
            $feedingColumns = [
                'id', 'livestock_unit_id', 'item_id', 'fed_on', 'quantity',
                'notes', 'voided_at', 'void_reason', 'voided_by', 'created_by',
            ];
            if ($canSeeCosts) {
                $feedingColumns[] = 'unit_cost';
                $feedingColumns[] = 'total_cost';
            }

            $feedings = $livestockUnit->feedings()
                ->with(['item', 'voider'])
                ->select($feedingColumns)
                ->orderByDesc('fed_on')
                ->orderByDesc('id')
                ->get();
        }

        $treatments = collect();
        if ($canSeeTreatments) {
            $treatmentColumns = [
                'id', 'livestock_unit_id', 'item_id', 'kind', 'given_on', 'dose_text',
                'quantity', 'withdrawal_until', 'withdrawal_applies_to', 'next_due_on',
                'notes', 'voided_at', 'void_reason', 'voided_by', 'created_by',
            ];
            if ($canSeeCosts) {
                $treatmentColumns[] = 'unit_cost';
                $treatmentColumns[] = 'total_cost';
            }

            $treatments = $livestockUnit->treatments()
                ->with(['item', 'voider'])
                ->select($treatmentColumns)
                ->orderByDesc('given_on')
                ->orderByDesc('id')
                ->get();
        }

        $activeEvents = $livestockUnit->events->filter(
            fn (UnitEvent $event): bool => $event->voided_at === null,
        );

        $productions = collect();
        if ($canSeeProductions) {
            $productions = $livestockUnit->productions()
                ->with(['product', 'lot', 'voider'])
                ->orderByDesc('produced_on')
                ->orderByDesc('id')
                ->get();
        }

        return view('admin.livestock.units.show', [
            'unit' => $livestockUnit,
            'currentQuantity' => $this->quantity->currentQuantityFromEvents($activeEvents),
            'age' => $this->age->forUnit($livestockUnit),
            'allowedEventTypes' => $allowedEventTypes,
            'canManage' => $canManage,
            'canSeeCosts' => $canSeeCosts,
            'canSeeFeedings' => $canSeeFeedings,
            'canSeeTreatments' => $canSeeTreatments,
            'canSeeProductions' => $canSeeProductions,
            'feedings' => $feedings,
            'treatments' => $treatments,
            'productions' => $productions,
            'unitCostSummary' => $canSeeCosts ? $this->unitCosts->summary($livestockUnit) : null,
            'canVoid' => $user->can('rows.void'),
            'canClose' => $canManage && $livestockUnit->status !== LivestockStatus::Closed,
            'shedOptions' => $canManage ? Shed::query()->orderBy('name')->pluck('name', 'id')->all() : [],
            'pondOptions' => $canManage ? Pond::query()->orderBy('name')->pluck('name', 'id')->all() : [],
            'supplierOptions' => $canManage && $canSeeCosts
                ? Supplier::query()->orderBy('name')->pluck('name', 'id')->all()
                : [],
            'sexOptions' => Sex::options(),
            'today' => now()->toDateString(),
        ]);
    }

    public function storeEvent(
        StoreUnitEventRequest $request,
        LivestockUnit $livestockUnit,
        RecordUnitEvent $action,
    ): RedirectResponse {
        $this->authorize('view', $livestockUnit);

        $event = $action->handle($livestockUnit, $request->validated());

        return redirect()
            ->route('livestock-units.show', $event->livestock_unit_id)
            ->with('status', __('admin.messages.event_recorded'));
    }

    public function voidEvent(
        VoidUnitEventRequest $request,
        LivestockUnit $livestockUnit,
        UnitEvent $unitEvent,
        VoidUnitEvent $action,
    ): RedirectResponse {
        $this->authorize('view', $livestockUnit);

        abort_unless((int) $unitEvent->livestock_unit_id === (int) $livestockUnit->getKey(), 404);

        $action->handle($livestockUnit, $unitEvent, $request->validated()['void_reason']);

        return redirect()
            ->route('livestock-units.show', $livestockUnit)
            ->with('status', __('admin.messages.event_voided'));
    }

    public function close(
        CloseLivestockUnitRequest $request,
        LivestockUnit $livestockUnit,
        CloseLivestockUnit $action,
    ): RedirectResponse {
        $this->authorize('update', $livestockUnit);

        $action->handle($livestockUnit, (bool) ($request->validated()['confirm'] ?? false));

        return redirect()
            ->route('livestock-units.show', $livestockUnit)
            ->with('status', __('admin.messages.unit_closed'));
    }

    /**
     * @return array<int, string>
     */
    private function allowedEventTypes(User $user): array
    {
        $allowed = [];

        foreach (UnitEventType::manuallyRecordableValues() as $value) {
            $type = UnitEventType::from($value);

            $can = match ($type) {
                UnitEventType::Death => $user->can('livestock_events.death'),
                UnitEventType::Weight => $user->can('livestock_events.weight'),
                default => $user->can('livestock_units.manage'),
            };

            if ($can) {
                $allowed[$value] = $type->label();
            }
        }

        return $allowed;
    }

    /**
     * @return array<int, string>
     */
    private function speciesOptions(): array
    {
        return Species::query()
            ->orderBy('name_en')
            ->get(['id', 'name_bn', 'name_en'])
            ->mapWithKeys(fn (Species $species): array => [
                $species->getKey() => $species->name_bn.' / '.$species->name_en,
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function breedOptions(): array
    {
        return Breed::query()
            ->with('species:id,name_bn,name_en')
            ->orderBy('name_en')
            ->get()
            ->mapWithKeys(fn (Breed $breed): array => [
                $breed->getKey() => $breed->name_bn.' / '.$breed->name_en
                    .($breed->species ? ' ('.$breed->species->name_en.')' : ''),
            ])
            ->all();
    }
}
