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
use App\Enums\WithdrawalType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CloseLivestockUnitRequest;
use App\Http\Requests\Admin\StoreLivestockUnitRequest;
use App\Http\Requests\Admin\StoreUnitEventRequest;
use App\Http\Requests\Admin\VoidUnitEventRequest;
use App\Models\Breed;
use App\Models\Feeding;
use App\Models\LivestockUnit;
use App\Models\Pond;
use App\Models\Production;
use App\Models\Shed;
use App\Models\Species;
use App\Models\Supplier;
use App\Models\Treatment;
use App\Models\UnitEvent;
use App\Models\UnitStocking;
use App\Models\User;
use App\Services\Accounting\UnitCostService;
use App\Services\Accounting\UnitQuantityService;
use App\Services\Livestock\UnitAgeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class LivestockUnitController extends Controller
{
    public function __construct(
        private readonly UnitQuantityService $quantity,
        private readonly UnitAgeService $age,
        private readonly UnitCostService $unitCosts,
    ) {}

    public function index(Request $request): InertiaResponse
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

        return Inertia::render('LivestockUnits/Index', [
            'title' => __('admin.livestock.title'),
            'filters' => [
                'sector' => $sector,
                'status' => $status,
                'species_id' => $speciesId !== null && $speciesId > 0 ? $speciesId : null,
            ],
            'options' => [
                'sectors' => SpeciesCategory::options(),
                'statuses' => LivestockStatus::options(),
                'species' => $this->speciesOptions(),
            ],
            'records' => $units->through(fn (LivestockUnit $unit): array => [
                'id' => $unit->getKey(),
                'code' => $unit->code,
                'tag_no' => $unit->tag_no,
                'tracking_mode' => $unit->tracking_mode->value,
                'tracking_mode_label' => $unit->tracking_mode->label(),
                'species_label' => $this->speciesLabel($unit->species),
                'shed_name' => $unit->shed?->name,
                'pond_name' => $unit->pond?->name,
                'status' => $unit->status->value,
                'status_label' => $unit->status->label(),
                'quantity' => $quantities[$unit->getKey()] ?? '0.000',
                'started_on' => $unit->started_on?->format('d/m/Y'),
                'show_url' => route('livestock-units.show', $unit),
            ]),
            'can' => [
                'manage' => $request->user()->can('livestock_units.manage'),
            ],
            'urls' => [
                'index' => route('livestock-units.index'),
                'create' => route('livestock-units.create'),
            ],
            'labels' => [
                'new' => __('admin.livestock.new'),
                'filter' => __('admin.common.filter'),
                'reset' => __('admin.common.reset'),
                'actions' => __('admin.common.actions'),
                'view' => __('admin.common.view'),
                'no_records' => __('admin.common.no_records'),
                'previous' => __('admin.common.previous'),
                'next' => __('admin.common.next'),
                'sector' => __('admin.livestock.filters.sector'),
                'status' => __('admin.livestock.filters.status'),
                'species' => __('admin.livestock.filters.species'),
                'code' => __('admin.livestock.fields.code'),
                'tracking_mode' => __('admin.livestock.fields.tracking_mode'),
                'quantity' => __('admin.livestock.fields.quantity'),
                'started_on' => __('admin.livestock.fields.started_on'),
                'mixed' => __('admin.livestock.fields.mixed'),
            ],
        ]);
    }

    public function create(): InertiaResponse
    {
        $this->authorize('create', LivestockUnit::class);

        return Inertia::render('LivestockUnits/Create', [
            'title' => __('admin.livestock.create_title'),
            'hint' => __('admin.livestock.create_hint'),
            'options' => [
                'tracking_modes' => TrackingMode::options(),
                'species' => $this->speciesOptions(),
                'breeds' => $this->breedOptions(),
                'sheds' => Shed::query()->orderBy('name')->pluck('name', 'id')->all(),
                'ponds' => Pond::query()->orderBy('name')->pluck('name', 'id')->all(),
                'dams' => LivestockUnit::query()->orderBy('code')->pluck('code', 'id')->all(),
                'sexes' => Sex::options(),
            ],
            'today' => now()->toDateString(),
            'defaults' => [
                'tracking_mode' => TrackingMode::Batch->value,
                'started_on' => now()->toDateString(),
            ],
            'urls' => [
                'store' => route('livestock-units.store'),
                'index' => route('livestock-units.index'),
            ],
            'labels' => [
                'back' => __('admin.common.back'),
                'save' => __('admin.common.save'),
                'cancel' => __('admin.common.cancel'),
                'delete' => __('admin.common.delete'),
                'none' => __('admin.common.none'),
                'code' => __('admin.livestock.fields.code'),
                'tracking_mode' => __('admin.livestock.fields.tracking_mode'),
                'species' => __('admin.livestock.fields.species'),
                'breed' => __('admin.livestock.fields.breed'),
                'shed' => __('admin.livestock.fields.shed'),
                'pond' => __('admin.livestock.fields.pond'),
                'tag_no' => __('admin.livestock.fields.tag_no'),
                'sex' => __('admin.livestock.fields.sex'),
                'dob' => __('admin.livestock.fields.dob'),
                'dam' => __('admin.livestock.fields.dam'),
                'started_on' => __('admin.livestock.fields.started_on'),
                'notes' => __('admin.livestock.fields.notes'),
                'stockings' => __('admin.livestock.sections.stockings'),
                'stockings_hint' => __('admin.livestock.fields.stockings_hint'),
                'stocking_species' => __('admin.livestock.fields.stocking_species'),
                'stocking_quantity' => __('admin.livestock.fields.stocking_quantity'),
                'avg_weight_g' => __('admin.livestock.fields.avg_weight_g'),
                'stocked_on' => __('admin.livestock.fields.stocked_on'),
                'add_stocking' => __('admin.livestock.fields.add_stocking'),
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

    public function show(LivestockUnit $livestockUnit, Request $request): InertiaResponse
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

        $canVoid = $user->can('rows.void');
        $canClose = $canManage && $livestockUnit->status !== LivestockStatus::Closed;

        $labels = $this->showLabels($canSeeCosts, $canSeeFeedings, $canSeeTreatments, $canSeeProductions);

        $props = [
            'title' => __('admin.livestock.detail_title', ['code' => $livestockUnit->code]),
            'unit' => [
                'id' => $livestockUnit->getKey(),
                'code' => $livestockUnit->code,
                'tracking_mode' => $livestockUnit->tracking_mode->value,
                'tracking_mode_label' => $livestockUnit->tracking_mode->label(),
                'species_label' => $this->speciesLabel($livestockUnit->species),
                'breed_name' => $livestockUnit->breed?->name_en,
                'shed_name' => $livestockUnit->shed?->name,
                'pond_name' => $livestockUnit->pond?->name,
                'tag_no' => $livestockUnit->tag_no,
                'sex' => $livestockUnit->sex?->value,
                'sex_label' => $livestockUnit->sex?->label(),
                'dob' => $livestockUnit->dob?->format('d/m/Y'),
                'dam' => $livestockUnit->dam === null ? null : [
                    'id' => $livestockUnit->dam->getKey(),
                    'code' => $livestockUnit->dam->code,
                    'show_url' => route('livestock-units.show', $livestockUnit->dam),
                ],
                'started_on' => $livestockUnit->started_on?->format('d/m/Y'),
                'closed_on' => $livestockUnit->closed_on?->format('d/m/Y'),
                'status' => $livestockUnit->status->value,
                'status_label' => $livestockUnit->status->label(),
                'notes' => $livestockUnit->notes,
                'current_quantity' => $this->quantity->currentQuantityFromEvents($activeEvents),
                'age' => $this->age->forUnit($livestockUnit),
            ],
            'stockings' => $livestockUnit->stockings->map(fn (UnitStocking $stocking): array => [
                'id' => $stocking->getKey(),
                'species_name' => app()->getLocale() === 'bn'
                    ? $stocking->species?->name_bn
                    : $stocking->species?->name_en,
                'quantity' => $stocking->quantity,
                'avg_weight_g' => $stocking->avg_weight_g,
                'stocked_on' => $stocking->stocked_on?->format('d/m/Y'),
            ])->values()->all(),
            'offspring' => $livestockUnit->offspring->map(fn (LivestockUnit $child): array => [
                'id' => $child->getKey(),
                'code' => $child->code,
                'sex_label' => $child->sex?->label(),
                'dob' => $child->dob?->format('d/m/Y'),
                'status_label' => $child->status->label(),
                'show_url' => route('livestock-units.show', $child),
            ])->values()->all(),
            'events' => $livestockUnit->events->map(function (UnitEvent $event) use ($canSeeCosts, $canVoid, $livestockUnit): array {
                $row = [
                    'id' => $event->getKey(),
                    'occurred_on' => $event->occurred_on?->format('d/m/Y'),
                    'type' => $event->type->value,
                    'type_label' => $event->type->label(),
                    'quantity' => $event->quantity,
                    'weight_kg' => $event->weight_kg,
                    'cause' => $event->cause,
                    'transfer_from' => $event->type === UnitEventType::Transfer
                        ? ($event->fromShed?->name ?? $event->fromPond?->name)
                        : null,
                    'transfer_to' => $event->type === UnitEventType::Transfer
                        ? ($event->toShed?->name ?? $event->toPond?->name)
                        : null,
                    'notes' => $event->notes,
                    'voided' => $event->isVoided(),
                    'void_reason' => $event->void_reason,
                    'voided_at' => $event->voided_at?->format('d/m/Y H:i'),
                ];

                if ($canSeeCosts) {
                    $row['amount'] = $event->amount;
                    $row['transport_cost'] = $event->transport_cost;
                    $row['supplier_name'] = $event->supplier?->name;
                }

                if ($canVoid && ! $event->isVoided()) {
                    $row['void_url'] = route('livestock-units.events.void', [$livestockUnit, $event]);
                }

                return $row;
            })->values()->all(),
            'options' => [
                'allowed_event_types' => $allowedEventTypes,
                'sheds' => $canManage ? Shed::query()->orderBy('name')->pluck('name', 'id')->all() : [],
                'ponds' => $canManage ? Pond::query()->orderBy('name')->pluck('name', 'id')->all() : [],
                'suppliers' => $canManage && $canSeeCosts
                    ? Supplier::query()->orderBy('name')->pluck('name', 'id')->all()
                    : [],
                'sexes' => Sex::options(),
            ],
            'can' => [
                'manage' => $canManage,
                'see_costs' => $canSeeCosts,
                'seeFeedings' => $canSeeFeedings,
                'seeTreatments' => $canSeeTreatments,
                'seeProductions' => $canSeeProductions,
                'void' => $canVoid,
                'close' => $canClose,
            ],
            'today' => now()->toDateString(),
            'urls' => [
                'index' => route('livestock-units.index'),
                'eventsStore' => route('livestock-units.events.store', $livestockUnit),
                'close' => route('livestock-units.close', $livestockUnit),
            ],
            'labels' => $labels,
        ];

        if ($canSeeFeedings) {
            $props['feedings'] = $feedings->map(function (Feeding $feeding) use ($canSeeCosts, $canVoid): array {
                $row = [
                    'id' => $feeding->getKey(),
                    'fed_on' => $feeding->fed_on?->format('d/m/Y'),
                    'item_name' => $feeding->item
                        ? (app()->getLocale() === 'bn' ? $feeding->item->name_bn : $feeding->item->name_en)
                        : null,
                    'quantity' => $feeding->quantity,
                    'notes' => $feeding->notes,
                    'voided' => $feeding->isVoided(),
                    'void_reason' => $feeding->void_reason,
                ];

                if ($canSeeCosts) {
                    $row['unit_cost'] = $feeding->unit_cost;
                    $row['total_cost'] = $feeding->total_cost;
                }

                if ($canVoid && ! $feeding->isVoided()) {
                    $row['void_url'] = route('feedings.void', $feeding);
                }

                return $row;
            })->values()->all();
            $props['urls']['feedings'] = route('feedings.index', ['livestock_unit_id' => $livestockUnit->id]);
        }

        if ($canSeeTreatments) {
            $props['treatments'] = $treatments->map(function (Treatment $treatment) use ($canSeeCosts, $canVoid): array {
                $withdrawalLabels = [];
                foreach ((array) ($treatment->withdrawal_applies_to ?? []) as $type) {
                    $enum = WithdrawalType::tryFrom((string) $type);
                    if ($enum !== null) {
                        $withdrawalLabels[] = $enum->label();
                    }
                }

                $row = [
                    'id' => $treatment->getKey(),
                    'given_on' => $treatment->given_on?->format('d/m/Y'),
                    'item_name' => $treatment->item
                        ? (app()->getLocale() === 'bn' ? $treatment->item->name_bn : $treatment->item->name_en)
                        : null,
                    'kind_label' => $treatment->kind?->label(),
                    'dose_text' => $treatment->dose_text,
                    'quantity' => $treatment->quantity,
                    'withdrawal_until' => $treatment->withdrawal_until?->format('d/m/Y'),
                    'withdrawal_labels' => implode(', ', $withdrawalLabels),
                    'next_due_on' => $treatment->next_due_on?->format('d/m/Y'),
                    'notes' => $treatment->notes,
                    'voided' => $treatment->isVoided(),
                    'void_reason' => $treatment->void_reason,
                ];

                if ($canSeeCosts) {
                    $row['unit_cost'] = $treatment->unit_cost;
                    $row['total_cost'] = $treatment->total_cost;
                }

                if ($canVoid && ! $treatment->isVoided()) {
                    $row['void_url'] = route('treatments.void', $treatment);
                }

                return $row;
            })->values()->all();
            $props['urls']['treatments'] = route('treatments.index', ['livestock_unit_id' => $livestockUnit->id]);
        }

        if ($canSeeProductions) {
            $props['productions'] = $productions->map(function (Production $production) use ($canVoid): array {
                $row = [
                    'id' => $production->getKey(),
                    'produced_on' => $production->produced_on?->format('d/m/Y'),
                    'product_name' => $production->product
                        ? (app()->getLocale() === 'bn' ? $production->product->name_bn : $production->product->name_en)
                        : null,
                    'quantity' => $production->quantity,
                    'lot_remaining' => $production->lot?->quantity_remaining,
                    'notes' => $production->notes,
                    'voided' => $production->isVoided(),
                    'void_reason' => $production->void_reason,
                ];

                if ($canVoid && ! $production->isVoided()) {
                    $row['void_url'] = route('productions.void', $production);
                }

                return $row;
            })->values()->all();
            $props['urls']['productions'] = route('productions.index', ['livestock_unit_id' => $livestockUnit->id]);
        }

        if ($canSeeCosts) {
            $props['costs'] = $this->unitCosts->summary($livestockUnit);
        }

        return Inertia::render('LivestockUnits/Show', $props);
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
     * @return array<string, string>
     */
    private function showLabels(
        bool $canSeeCosts,
        bool $canSeeFeedings,
        bool $canSeeTreatments,
        bool $canSeeProductions,
    ): array {
        $labels = [
            'back' => __('admin.common.back'),
            'actions' => __('admin.common.actions'),
            'active' => __('admin.common.active'),
            'none' => __('admin.common.none'),
            'cancel' => __('admin.common.cancel'),
            'confirm_delete' => __('admin.common.confirm_delete'),
            'overview' => __('admin.livestock.sections.overview'),
            'events' => __('admin.livestock.sections.events'),
            'stockings' => __('admin.livestock.sections.stockings'),
            'offspring' => __('admin.livestock.sections.offspring'),
            'event_form' => __('admin.livestock.sections.event_form'),
            'close' => __('admin.livestock.sections.close'),
            'code' => __('admin.livestock.fields.code'),
            'tracking_mode' => __('admin.livestock.fields.tracking_mode'),
            'species' => __('admin.livestock.fields.species'),
            'breed' => __('admin.livestock.fields.breed'),
            'shed' => __('admin.livestock.fields.shed'),
            'pond' => __('admin.livestock.fields.pond'),
            'tag_no' => __('admin.livestock.fields.tag_no'),
            'sex' => __('admin.livestock.fields.sex'),
            'dob' => __('admin.livestock.fields.dob'),
            'dam' => __('admin.livestock.fields.dam'),
            'started_on' => __('admin.livestock.fields.started_on'),
            'closed_on' => __('admin.livestock.fields.closed_on'),
            'status' => __('admin.livestock.fields.status'),
            'quantity' => __('admin.livestock.fields.quantity'),
            'age' => __('admin.livestock.fields.age'),
            'months' => __('admin.livestock.fields.months'),
            'days' => __('admin.livestock.fields.days'),
            'notes' => __('admin.livestock.fields.notes'),
            'mixed' => __('admin.livestock.fields.mixed'),
            'stocking_species' => __('admin.livestock.fields.stocking_species'),
            'stocking_quantity' => __('admin.livestock.fields.stocking_quantity'),
            'avg_weight_g' => __('admin.livestock.fields.avg_weight_g'),
            'stocked_on' => __('admin.livestock.fields.stocked_on'),
            'no_stockings' => __('admin.livestock.fields.no_stockings'),
            'event_type' => __('admin.livestock.fields.event_type'),
            'occurred_on' => __('admin.livestock.fields.occurred_on'),
            'event_quantity' => __('admin.livestock.fields.event_quantity'),
            'weight_kg' => __('admin.livestock.fields.weight_kg'),
            'cause' => __('admin.livestock.fields.cause'),
            'event_notes' => __('admin.livestock.fields.event_notes'),
            'from_shed' => __('admin.livestock.fields.from_shed'),
            'to_shed' => __('admin.livestock.fields.to_shed'),
            'from_pond' => __('admin.livestock.fields.from_pond'),
            'to_pond' => __('admin.livestock.fields.to_pond'),
            'child_code' => __('admin.livestock.fields.child_code'),
            'child_tag_no' => __('admin.livestock.fields.child_tag_no'),
            'child_sex' => __('admin.livestock.fields.child_sex'),
            'child_weight_kg' => __('admin.livestock.fields.child_weight_kg'),
            'no_events' => __('admin.livestock.fields.no_events'),
            'voided' => __('admin.livestock.fields.voided'),
            'record_event' => __('admin.livestock.fields.record_event'),
            'void_action' => __('admin.livestock.fields.void_action'),
            'close_action' => __('admin.livestock.fields.close_action'),
            'confirm_close' => __('admin.livestock.fields.confirm_close'),
            'confirm_close_action' => __('admin.livestock.fields.confirm_close_action'),
            'event_form_hint' => __('admin.livestock.fields.event_form_hint'),
            'no_event_permission' => __('admin.livestock.fields.no_event_permission'),
            'void_reason' => __('admin.livestock.fields.void_reason'),
        ];

        if ($canSeeCosts) {
            $labels = array_merge($labels, [
                'costs' => __('admin.livestock.sections.costs'),
                'amount' => __('admin.livestock.fields.amount'),
                'transport_cost' => __('admin.livestock.fields.transport_cost'),
                'supplier' => __('admin.livestock.fields.supplier'),
                'costs_title' => __('admin.costs.title'),
                'costs_hint' => __('admin.costs.hint'),
                'costs_purchase' => __('admin.costs.fields.purchase'),
                'costs_transport' => __('admin.costs.fields.transport'),
                'costs_feeding' => __('admin.costs.fields.feeding'),
                'costs_treatment' => __('admin.costs.fields.treatment'),
                'costs_direct_expenses' => __('admin.costs.fields.direct_expenses'),
                'costs_total' => __('admin.costs.fields.total'),
                'feeding_unit_cost' => __('admin.feedings.fields.unit_cost'),
                'feeding_total_cost' => __('admin.feedings.fields.total_cost'),
                'treatment_unit_cost' => __('admin.treatments.fields.unit_cost'),
                'treatment_total_cost' => __('admin.treatments.fields.total_cost'),
            ]);
        }

        if ($canSeeFeedings) {
            $labels = array_merge($labels, [
                'feedings' => __('admin.livestock.sections.feedings'),
                'feeding_title' => __('admin.feedings.title'),
                'feeding_date' => __('admin.feedings.fields.date'),
                'feeding_item' => __('admin.feedings.fields.item'),
                'feeding_quantity' => __('admin.feedings.fields.quantity'),
                'feeding_notes' => __('admin.feedings.fields.notes'),
                'feeding_status' => __('admin.feedings.fields.status'),
                'feeding_voided' => __('admin.feedings.fields.voided'),
                'feeding_void_reason' => __('admin.feedings.fields.void_reason'),
                'feeding_void_action' => __('admin.feedings.fields.void_action'),
                'feeding_empty' => __('admin.feedings.empty'),
            ]);
        }

        if ($canSeeTreatments) {
            $labels = array_merge($labels, [
                'treatments' => __('admin.livestock.sections.treatments'),
                'treatment_title' => __('admin.treatments.title'),
                'treatment_date' => __('admin.treatments.fields.date'),
                'treatment_item' => __('admin.treatments.fields.item'),
                'treatment_kind' => __('admin.treatments.fields.kind'),
                'treatment_dose_text' => __('admin.treatments.fields.dose_text'),
                'treatment_quantity' => __('admin.treatments.fields.quantity'),
                'treatment_withdrawal_until' => __('admin.treatments.fields.withdrawal_until'),
                'treatment_next_due_on' => __('admin.treatments.fields.next_due_on'),
                'treatment_notes' => __('admin.treatments.fields.notes'),
                'treatment_status' => __('admin.treatments.fields.status'),
                'treatment_voided' => __('admin.treatments.fields.voided'),
                'treatment_void_reason' => __('admin.treatments.fields.void_reason'),
                'treatment_void_action' => __('admin.treatments.fields.void_action'),
                'treatment_empty' => __('admin.treatments.empty'),
            ]);
        }

        if ($canSeeProductions) {
            $labels = array_merge($labels, [
                'productions' => __('admin.livestock.sections.productions'),
                'production_title' => __('admin.productions.title'),
                'production_date' => __('admin.productions.fields.date'),
                'production_product' => __('admin.productions.fields.product'),
                'production_quantity' => __('admin.productions.fields.quantity'),
                'production_lot_remaining' => __('admin.productions.fields.lot_remaining'),
                'production_notes' => __('admin.productions.fields.notes'),
                'production_status' => __('admin.productions.fields.status'),
                'production_voided' => __('admin.productions.fields.voided'),
                'production_void_reason' => __('admin.productions.fields.void_reason'),
                'production_void_action' => __('admin.productions.fields.void_action'),
                'production_empty' => __('admin.productions.empty'),
            ]);
        }

        return $labels;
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

    private function speciesLabel(?Species $species): string
    {
        if ($species === null) {
            return __('admin.livestock.fields.mixed');
        }

        return app()->getLocale() === 'bn' ? $species->name_bn : $species->name_en;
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
