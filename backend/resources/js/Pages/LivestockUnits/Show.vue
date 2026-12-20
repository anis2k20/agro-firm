<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import DataTable from '@/components/app/DataTable.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Select from '@/components/app/Select.vue';
import Checkbox from '@/components/app/Checkbox.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import RowVoidForm from '@/components/app/RowVoidForm.vue';
import type { AppPageProps, TableColumn } from '@/types';

defineOptions({ layout: AdminLayout });

interface DamLink {
    id: number;
    code: string;
    show_url: string;
}

interface UnitDetail {
    id: number;
    code: string;
    tracking_mode: string;
    tracking_mode_label: string;
    species_label: string;
    breed_name: string | null;
    shed_name: string | null;
    pond_name: string | null;
    tag_no: string | null;
    sex: string | null;
    sex_label: string | null;
    dob: string | null;
    dam: DamLink | null;
    started_on: string | null;
    closed_on: string | null;
    status: string;
    status_label: string;
    notes: string | null;
    current_quantity: string;
    age: { months: number; days: number };
}

interface StockingRow {
    id: number;
    species_name: string | null;
    quantity: string;
    avg_weight_g: string | null;
    stocked_on: string | null;
}

interface OffspringRow {
    id: number;
    code: string;
    sex_label: string | null;
    dob: string | null;
    status_label: string;
    show_url: string;
}

interface EventRow {
    id: number;
    occurred_on: string | null;
    type: string;
    type_label: string;
    quantity: string | null;
    weight_kg: string | null;
    cause: string | null;
    transfer_from: string | null;
    transfer_to: string | null;
    notes: string | null;
    voided: boolean;
    void_reason: string | null;
    voided_at: string | null;
    amount?: string | null;
    transport_cost?: string | null;
    supplier_name?: string | null;
    void_url?: string;
}

interface FeedingRow {
    id: number;
    fed_on: string | null;
    item_name: string | null;
    quantity: string;
    notes: string | null;
    voided: boolean;
    void_reason: string | null;
    unit_cost?: string | null;
    total_cost?: string | null;
    void_url?: string;
}

interface TreatmentRow {
    id: number;
    given_on: string | null;
    item_name: string | null;
    kind_label: string | null;
    dose_text: string | null;
    quantity: string;
    withdrawal_until: string | null;
    withdrawal_labels: string;
    next_due_on: string | null;
    notes: string | null;
    voided: boolean;
    void_reason: string | null;
    unit_cost?: string | null;
    total_cost?: string | null;
    void_url?: string;
}

interface ProductionRow {
    id: number;
    produced_on: string | null;
    product_name: string | null;
    quantity: string;
    lot_remaining: string | null;
    notes: string | null;
    voided: boolean;
    void_reason: string | null;
    void_url?: string;
}

interface CostSummary {
    purchase: string;
    transport: string;
    feeding: string;
    treatment: string;
    direct_expenses: string;
    total: string;
}

interface EventForm {
    type: string;
    occurred_on: string;
    quantity: string;
    weight_kg: string;
    amount: string;
    transport_cost: string;
    supplier_id: string;
    from_shed_id: string;
    to_shed_id: string;
    from_pond_id: string;
    to_pond_id: string;
    cause: string;
    child_code: string;
    child_tag_no: string;
    child_sex: string;
    child_weight_kg: string;
    notes: string;
}

const props = defineProps<{
    title: string;
    unit: UnitDetail;
    stockings: StockingRow[];
    offspring: OffspringRow[];
    events: EventRow[];
    feedings?: FeedingRow[];
    treatments?: TreatmentRow[];
    productions?: ProductionRow[];
    costs?: CostSummary;
    options: {
        allowed_event_types: Record<string, string>;
        sheds: Record<string, string>;
        ponds: Record<string, string>;
        suppliers: Record<string, string>;
        sexes: Record<string, string>;
    };
    can: {
        manage: boolean;
        see_costs: boolean;
        seeFeedings: boolean;
        seeTreatments: boolean;
        seeProductions: boolean;
        void: boolean;
        close: boolean;
    };
    today: string;
    urls: {
        index: string;
        eventsStore: string;
        close: string;
        feedings?: string;
        treatments?: string;
        productions?: string;
    };
    labels: Record<string, string>;
}>();

const page = usePage<AppPageProps>();

function toOptions(map: Record<string, string>): { value: string; label: string }[] {
    return Object.entries(map).map(([value, label]) => ({ value, label }));
}

const eventTypeOptions = computed(() => toOptions(props.options.allowed_event_types));
const shedOptions = computed(() => toOptions(props.options.sheds));
const pondOptions = computed(() => toOptions(props.options.ponds));
const supplierOptions = computed(() => toOptions(props.options.suppliers));
const sexOptions = computed(() => toOptions(props.options.sexes));

const hasEventForm = computed(() => eventTypeOptions.value.length > 0);

const eventForm = useForm<EventForm>({
    type: Object.keys(props.options.allowed_event_types)[0] ?? '',
    occurred_on: props.today,
    quantity: '',
    weight_kg: '',
    amount: '',
    transport_cost: '',
    supplier_id: '',
    from_shed_id: '',
    to_shed_id: '',
    from_pond_id: '',
    to_pond_id: '',
    cause: '',
    child_code: '',
    child_tag_no: '',
    child_sex: '',
    child_weight_kg: '',
    notes: '',
});

const eventErrors = computed<Record<string, string | undefined>>(
    () => eventForm.errors as unknown as Record<string, string | undefined>,
);

function submitEvent(): void {
    eventForm.post(props.urls.eventsStore, {
        preserveScroll: true,
        onSuccess: () => {
            eventForm.reset();
            eventForm.clearErrors();
        },
    });
}

const closeForm = useForm({ confirm: false });
const closeConfirming = ref(false);
const closeErrors = computed<Record<string, string | undefined>>(
    () => closeForm.errors as unknown as Record<string, string | undefined>,
);

function askClose(): void {
    closeConfirming.value = true;
}

function confirmClose(): void {
    closeForm.post(props.urls.close, {
        preserveScroll: true,
        onSuccess: () => {
            closeConfirming.value = false;
            closeForm.reset();
        },
        onError: () => {
            closeConfirming.value = false;
        },
    });
}

const stockingColumns = computed<TableColumn[]>(() => [
    { key: 'species_name', label: props.labels.stocking_species },
    { key: 'quantity', label: props.labels.stocking_quantity },
    { key: 'avg_weight_g', label: props.labels.avg_weight_g },
    { key: 'stocked_on', label: props.labels.stocked_on },
]);

const offspringColumns = computed<TableColumn[]>(() => [
    { key: 'code', label: props.labels.code },
    { key: 'sex_label', label: props.labels.sex },
    { key: 'dob', label: props.labels.dob },
    { key: 'status_label', label: props.labels.status },
]);

const eventColumns = computed<TableColumn[]>(() => {
    const columns: TableColumn[] = [
        { key: 'occurred_on', label: props.labels.occurred_on },
        { key: 'type_label', label: props.labels.event_type },
        { key: 'quantity', label: props.labels.event_quantity },
        { key: 'weight_kg', label: props.labels.weight_kg },
        { key: 'cause', label: props.labels.cause },
    ];

    if (props.can.see_costs) {
        columns.push(
            { key: 'amount', label: props.labels.amount },
            { key: 'transport_cost', label: props.labels.transport_cost },
        );
    }

    columns.push(
        { key: 'notes', label: props.labels.notes },
        { key: 'status', label: props.labels.status },
    );

    if (props.can.void) {
        columns.push({ key: 'actions', label: props.labels.actions });
    }

    return columns;
});

const feedingColumns = computed<TableColumn[]>(() => {
    const columns: TableColumn[] = [
        { key: 'fed_on', label: props.labels.feeding_date },
        { key: 'item_name', label: props.labels.feeding_item },
        { key: 'quantity', label: props.labels.feeding_quantity },
    ];

    if (props.can.see_costs) {
        columns.push(
            { key: 'unit_cost', label: props.labels.feeding_unit_cost },
            { key: 'total_cost', label: props.labels.feeding_total_cost },
        );
    }

    columns.push(
        { key: 'notes', label: props.labels.feeding_notes },
        { key: 'status', label: props.labels.feeding_status },
    );

    if (props.can.void) {
        columns.push({ key: 'actions', label: props.labels.actions });
    }

    return columns;
});

const treatmentColumns = computed<TableColumn[]>(() => {
    const columns: TableColumn[] = [
        { key: 'given_on', label: props.labels.treatment_date },
        { key: 'item_name', label: props.labels.treatment_item },
        { key: 'kind_label', label: props.labels.treatment_kind },
        { key: 'dose_text', label: props.labels.treatment_dose_text },
        { key: 'quantity', label: props.labels.treatment_quantity },
    ];

    if (props.can.see_costs) {
        columns.push(
            { key: 'unit_cost', label: props.labels.treatment_unit_cost },
            { key: 'total_cost', label: props.labels.treatment_total_cost },
        );
    }

    columns.push(
        { key: 'withdrawal_until', label: props.labels.treatment_withdrawal_until },
        { key: 'next_due_on', label: props.labels.treatment_next_due_on },
        { key: 'notes', label: props.labels.treatment_notes },
        { key: 'status', label: props.labels.treatment_status },
    );

    if (props.can.void) {
        columns.push({ key: 'actions', label: props.labels.actions });
    }

    return columns;
});

const productionColumns = computed<TableColumn[]>(() => {
    const columns: TableColumn[] = [
        { key: 'produced_on', label: props.labels.production_date },
        { key: 'product_name', label: props.labels.production_product },
        { key: 'quantity', label: props.labels.production_quantity },
        { key: 'lot_remaining', label: props.labels.production_lot_remaining },
        { key: 'notes', label: props.labels.production_notes },
        { key: 'status', label: props.labels.production_status },
    ];

    if (props.can.void) {
        columns.push({ key: 'actions', label: props.labels.actions });
    }

    return columns;
});

function statusClass(value: string): string {
    if (value === 'running') {
        return 'bg-success-soft text-success-soft-foreground';
    }

    if (value === 'partially_sold') {
        return 'bg-warning-soft text-warning-soft-foreground';
    }

    return 'bg-muted text-muted-foreground';
}

function display(value: string | number | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return String(value);
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title">
        <template #actions>
            <Link
                :href="urls.index"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.back }}
            </Link>
        </template>
    </PageHeader>

    <div class="-mt-3 mb-5 flex flex-wrap items-center gap-2">
        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium" :class="statusClass(unit.status)">
            {{ unit.status_label }}
        </span>
        <span class="text-sm text-muted-foreground">{{ unit.tracking_mode_label }} — {{ unit.species_label }}</span>
    </div>

    <nav class="mb-4 flex flex-wrap gap-2 border-b border-border pb-2" :aria-label="title">
        <a href="#overview" class="rounded-lg px-3 py-1.5 text-sm font-medium text-primary hover:bg-accent">
            {{ labels.overview }}
        </a>
        <a href="#events" class="rounded-lg px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent">
            {{ labels.events }}
        </a>
        <a
            v-if="can.seeFeedings"
            href="#feedings"
            class="rounded-lg px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
        >
            {{ labels.feedings }}
        </a>
        <a
            v-if="can.seeTreatments"
            href="#treatments"
            class="rounded-lg px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
        >
            {{ labels.treatments }}
        </a>
        <a
            v-if="can.seeProductions"
            href="#productions"
            class="rounded-lg px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
        >
            {{ labels.productions }}
        </a>
        <a
            v-if="can.see_costs"
            href="#costs"
            class="rounded-lg px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
        >
            {{ labels.costs }}
        </a>
    </nav>

    <ShadCard as="section" id="overview" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.overview }}</h2>

        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.code }}</dt>
                <dd class="text-sm text-foreground">{{ unit.code }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.tracking_mode }}</dt>
                <dd class="text-sm text-foreground">{{ unit.tracking_mode_label }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.species }}</dt>
                <dd class="text-sm text-foreground">{{ unit.species_label }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.breed }}</dt>
                <dd class="text-sm text-foreground">{{ display(unit.breed_name) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.shed }}</dt>
                <dd class="text-sm text-foreground">{{ display(unit.shed_name) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.pond }}</dt>
                <dd class="text-sm text-foreground">{{ display(unit.pond_name) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.tag_no }}</dt>
                <dd class="text-sm text-foreground">{{ display(unit.tag_no) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.sex }}</dt>
                <dd class="text-sm text-foreground">{{ display(unit.sex_label) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.dob }}</dt>
                <dd class="text-sm text-foreground">{{ display(unit.dob) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.dam }}</dt>
                <dd class="text-sm text-foreground">
                    <Link v-if="unit.dam" :href="unit.dam.show_url" class="text-primary hover:underline">
                        {{ unit.dam.code }}
                    </Link>
                    <span v-else>—</span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.started_on }}</dt>
                <dd class="text-sm text-foreground">{{ display(unit.started_on) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.closed_on }}</dt>
                <dd class="text-sm text-foreground">{{ display(unit.closed_on) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.quantity }}</dt>
                <dd class="text-sm font-semibold text-foreground">{{ unit.current_quantity }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.age }}</dt>
                <dd class="text-sm text-foreground">
                    {{ unit.age.months }} {{ labels.months }} {{ unit.age.days }} {{ labels.days }}
                </dd>
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.notes }}</dt>
                <dd class="text-sm text-foreground">{{ display(unit.notes) }}</dd>
            </div>
        </dl>

        <section class="mt-6 space-y-3">
            <h3 class="text-base font-semibold text-foreground">{{ labels.stockings }}</h3>
            <DataTable :columns="stockingColumns" :rows="stockings" :empty="labels.no_stockings" />
        </section>

        <section v-if="offspring.length > 0" class="mt-6 space-y-3">
            <h3 class="text-base font-semibold text-foreground">{{ labels.offspring }}</h3>
            <DataTable :columns="offspringColumns" :rows="offspring">
                <template #cell-code="{ row }">
                    <Link :href="row.show_url" class="font-medium text-primary hover:underline">{{ row.code }}</Link>
                </template>
            </DataTable>
        </section>

        <section v-if="can.close" class="mt-6 space-y-3">
            <h3 class="text-base font-semibold text-foreground">{{ labels.close }}</h3>
            <form class="space-y-3" novalidate @submit.prevent="askClose">
                <Checkbox id="close-confirm" v-model="closeForm.confirm" :label="labels.confirm_close" />
                <p v-if="closeErrors.confirm" class="text-xs font-medium text-destructive" role="alert">
                    {{ closeErrors.confirm }}
                </p>
                <p v-if="closeErrors.status" class="text-xs font-medium text-destructive" role="alert">
                    {{ closeErrors.status }}
                </p>
                <ShadButton
                    type="submit"
                    class="rounded-lg bg-destructive px-3 py-1.5 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-60"
                    :disabled="closeForm.processing"
                >
                    {{ labels.close_action }}
                </ShadButton>

                <ConfirmDialog
                    :show="closeConfirming"
                    :title="labels.close"
                    :message="labels.confirm_close_action"
                    :confirm-label="labels.close_action"
                    :cancel-label="labels.cancel"
                    :processing="closeForm.processing"
                    destructive
                    @confirm="confirmClose"
                    @cancel="closeConfirming = false"
                />
            </form>
        </section>
    </ShadCard>

    <ShadCard as="section" id="events" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="mb-4 text-lg font-semibold text-foreground">{{ labels.events }}</h2>

        <section class="mb-6 space-y-4">
            <h3 class="text-base font-semibold text-foreground">{{ labels.event_form }}</h3>

            <template v-if="hasEventForm">
                <p class="text-xs text-muted-foreground">{{ labels.event_form_hint }}</p>

                <form class="space-y-4" novalidate @submit.prevent="submitEvent">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <FormField :label="labels.event_type" for-id="event-type" :error="eventErrors.type" required>
                            <Select
                                id="event-type"
                                v-model="eventForm.type"
                                name="type"
                                :options="eventTypeOptions"
                                :invalid="Boolean(eventErrors.type)"
                            />
                        </FormField>

                        <FormField :label="labels.occurred_on" for-id="event-occurred-on" :error="eventErrors.occurred_on" required>
                            <TextInput
                                id="event-occurred-on"
                                v-model="eventForm.occurred_on"
                                type="date"
                                name="occurred_on"
                                :max="today"
                                required
                                :invalid="Boolean(eventErrors.occurred_on)"
                            />
                        </FormField>

                        <FormField :label="labels.event_quantity" for-id="event-quantity" :error="eventErrors.quantity">
                            <TextInput
                                id="event-quantity"
                                v-model="eventForm.quantity"
                                type="number"
                                name="quantity"
                                min="0"
                                step="0.001"
                                inputmode="decimal"
                                :invalid="Boolean(eventErrors.quantity)"
                            />
                        </FormField>

                        <FormField :label="labels.weight_kg" for-id="event-weight" :error="eventErrors.weight_kg">
                            <TextInput
                                id="event-weight"
                                v-model="eventForm.weight_kg"
                                type="number"
                                name="weight_kg"
                                min="0"
                                step="0.001"
                                inputmode="decimal"
                                :invalid="Boolean(eventErrors.weight_kg)"
                            />
                        </FormField>

                        <template v-if="can.manage && can.see_costs">
                            <FormField :label="labels.amount" for-id="event-amount" :error="eventErrors.amount">
                                <TextInput
                                    id="event-amount"
                                    v-model="eventForm.amount"
                                    type="number"
                                    name="amount"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    :invalid="Boolean(eventErrors.amount)"
                                />
                            </FormField>

                            <FormField
                                :label="labels.transport_cost"
                                for-id="event-transport"
                                :error="eventErrors.transport_cost"
                            >
                                <TextInput
                                    id="event-transport"
                                    v-model="eventForm.transport_cost"
                                    type="number"
                                    name="transport_cost"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    :invalid="Boolean(eventErrors.transport_cost)"
                                />
                            </FormField>

                            <FormField :label="labels.supplier" for-id="event-supplier" :error="eventErrors.supplier_id">
                                <Select
                                    id="event-supplier"
                                    v-model="eventForm.supplier_id"
                                    name="supplier_id"
                                    :options="supplierOptions"
                                    :placeholder="labels.none"
                                    :invalid="Boolean(eventErrors.supplier_id)"
                                />
                            </FormField>
                        </template>

                        <template v-if="can.manage">
                            <FormField :label="labels.from_shed" for-id="event-from-shed" :error="eventErrors.from_shed_id">
                                <Select
                                    id="event-from-shed"
                                    v-model="eventForm.from_shed_id"
                                    name="from_shed_id"
                                    :options="shedOptions"
                                    :placeholder="labels.none"
                                    :invalid="Boolean(eventErrors.from_shed_id)"
                                />
                            </FormField>

                            <FormField :label="labels.to_shed" for-id="event-to-shed" :error="eventErrors.to_shed_id">
                                <Select
                                    id="event-to-shed"
                                    v-model="eventForm.to_shed_id"
                                    name="to_shed_id"
                                    :options="shedOptions"
                                    :placeholder="labels.none"
                                    :invalid="Boolean(eventErrors.to_shed_id)"
                                />
                            </FormField>

                            <FormField :label="labels.from_pond" for-id="event-from-pond" :error="eventErrors.from_pond_id">
                                <Select
                                    id="event-from-pond"
                                    v-model="eventForm.from_pond_id"
                                    name="from_pond_id"
                                    :options="pondOptions"
                                    :placeholder="labels.none"
                                    :invalid="Boolean(eventErrors.from_pond_id)"
                                />
                            </FormField>

                            <FormField :label="labels.to_pond" for-id="event-to-pond" :error="eventErrors.to_pond_id">
                                <Select
                                    id="event-to-pond"
                                    v-model="eventForm.to_pond_id"
                                    name="to_pond_id"
                                    :options="pondOptions"
                                    :placeholder="labels.none"
                                    :invalid="Boolean(eventErrors.to_pond_id)"
                                />
                            </FormField>
                        </template>

                        <FormField :label="labels.cause" for-id="event-cause" :error="eventErrors.cause">
                            <TextInput
                                id="event-cause"
                                v-model="eventForm.cause"
                                name="cause"
                                maxlength="150"
                                :invalid="Boolean(eventErrors.cause)"
                            />
                        </FormField>

                        <template v-if="can.manage">
                            <FormField :label="labels.child_code" for-id="child-code" :error="eventErrors.child_code">
                                <TextInput
                                    id="child-code"
                                    v-model="eventForm.child_code"
                                    name="child_code"
                                    maxlength="30"
                                    :invalid="Boolean(eventErrors.child_code)"
                                />
                            </FormField>

                            <FormField :label="labels.child_tag_no" for-id="child-tag" :error="eventErrors.child_tag_no">
                                <TextInput
                                    id="child-tag"
                                    v-model="eventForm.child_tag_no"
                                    name="child_tag_no"
                                    maxlength="40"
                                    :invalid="Boolean(eventErrors.child_tag_no)"
                                />
                            </FormField>

                            <FormField :label="labels.child_sex" for-id="child-sex" :error="eventErrors.child_sex">
                                <Select
                                    id="child-sex"
                                    v-model="eventForm.child_sex"
                                    name="child_sex"
                                    :options="sexOptions"
                                    :placeholder="labels.none"
                                    :invalid="Boolean(eventErrors.child_sex)"
                                />
                            </FormField>

                            <FormField
                                :label="labels.child_weight_kg"
                                for-id="child-weight"
                                :error="eventErrors.child_weight_kg"
                            >
                                <TextInput
                                    id="child-weight"
                                    v-model="eventForm.child_weight_kg"
                                    type="number"
                                    name="child_weight_kg"
                                    min="0"
                                    step="0.001"
                                    inputmode="decimal"
                                    :invalid="Boolean(eventErrors.child_weight_kg)"
                                />
                            </FormField>
                        </template>

                        <div class="sm:col-span-2 lg:col-span-3">
                            <FormField :label="labels.event_notes" for-id="event-notes" :error="eventErrors.notes">
                                <TextArea
                                    id="event-notes"
                                    v-model="eventForm.notes"
                                    name="notes"
                                    :rows="2"
                                    maxlength="2000"
                                    :invalid="Boolean(eventErrors.notes)"
                                />
                            </FormField>
                        </div>
                    </div>

                    <p
                        v-if="eventErrors.transfer_location"
                        class="text-xs font-medium text-destructive"
                        role="alert"
                    >
                        {{ eventErrors.transfer_location }}
                    </p>

                    <div>
                        <ShadButton
                            type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="eventForm.processing"
                            :aria-busy="eventForm.processing ? 'true' : 'false'"
                        >
                            {{ labels.record_event }}
                        </ShadButton>
                    </div>
                </form>
            </template>

            <p v-else class="text-sm text-muted-foreground">{{ labels.no_event_permission }}</p>
        </section>

        <section class="space-y-3">
            <h3 class="text-base font-semibold text-foreground">{{ labels.events }}</h3>
            <DataTable :columns="eventColumns" :rows="events" :empty="labels.no_events">
                <template #cell-cause="{ row }">
                    <span>{{ display(row.cause) }}</span>
                    <div v-if="row.type === 'transfer'" class="text-xs text-muted-foreground">
                        {{ display(row.transfer_from) }} → {{ display(row.transfer_to) }}
                    </div>
                </template>
                <template #cell-amount="{ row }">
                    <span>{{ display(row.amount) }}</span>
                    <div v-if="row.supplier_name" class="text-xs text-muted-foreground">{{ row.supplier_name }}</div>
                </template>
                <template #cell-status="{ row }">
                    <template v-if="row.voided">
                        <span class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                            {{ labels.voided }}
                        </span>
                        <div class="text-xs text-muted-foreground">{{ row.void_reason }}</div>
                        <div v-if="row.voided_at" class="text-xs text-muted-foreground">{{ row.voided_at }}</div>
                    </template>
                    <span v-else class="inline-flex items-center rounded-full bg-success-soft px-2 py-0.5 text-xs font-medium text-success-soft-foreground">
                        {{ labels.active }}
                    </span>
                </template>
                <template #cell-actions="{ row }">
                    <RowVoidForm
                        v-if="row.void_url"
                        :url="row.void_url"
                        :placeholder="labels.void_reason"
                        :action-label="labels.void_action"
                        :confirm-title="labels.void_action"
                        :confirm-message="labels.confirm_delete"
                        :cancel-label="labels.cancel"
                    />
                </template>
            </DataTable>
        </section>
    </ShadCard>

    <ShadCard as="section" v-if="can.seeFeedings" id="feedings" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold text-foreground">{{ labels.feedings }}</h2>
            <Link
                :href="urls.feedings ?? '#'"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.feeding_title }}
            </Link>
        </div>

        <DataTable :columns="feedingColumns" :rows="feedings ?? []" :empty="labels.feeding_empty">
            <template #cell-status="{ row }">
                <template v-if="row.voided">
                    <span class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                        {{ labels.feeding_voided }}
                    </span>
                    <div class="text-xs text-muted-foreground">{{ row.void_reason }}</div>
                </template>
                <span v-else class="inline-flex items-center rounded-full bg-success-soft px-2 py-0.5 text-xs font-medium text-success-soft-foreground">
                    {{ labels.active }}
                </span>
            </template>
            <template #cell-actions="{ row }">
                <RowVoidForm
                    v-if="row.void_url"
                    :url="row.void_url"
                    :placeholder="labels.feeding_void_reason"
                    :action-label="labels.feeding_void_action"
                    :confirm-title="labels.feeding_void_action"
                    :confirm-message="labels.confirm_delete"
                    :cancel-label="labels.cancel"
                    :minlength="3"
                />
            </template>
        </DataTable>
    </ShadCard>

    <ShadCard as="section" v-if="can.seeTreatments" id="treatments" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold text-foreground">{{ labels.treatments }}</h2>
            <Link
                :href="urls.treatments ?? '#'"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.treatment_title }}
            </Link>
        </div>

        <DataTable :columns="treatmentColumns" :rows="treatments ?? []" :empty="labels.treatment_empty">
            <template #cell-withdrawal_until="{ row }">
                <template v-if="row.withdrawal_until">
                    <span>{{ row.withdrawal_until }}</span>
                    <div v-if="row.withdrawal_labels" class="text-xs text-muted-foreground">
                        {{ row.withdrawal_labels }}
                    </div>
                </template>
                <span v-else>—</span>
            </template>
            <template #cell-status="{ row }">
                <template v-if="row.voided">
                    <span class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                        {{ labels.treatment_voided }}
                    </span>
                    <div class="text-xs text-muted-foreground">{{ row.void_reason }}</div>
                </template>
                <span v-else class="inline-flex items-center rounded-full bg-success-soft px-2 py-0.5 text-xs font-medium text-success-soft-foreground">
                    {{ labels.active }}
                </span>
            </template>
            <template #cell-actions="{ row }">
                <RowVoidForm
                    v-if="row.void_url"
                    :url="row.void_url"
                    :placeholder="labels.treatment_void_reason"
                    :action-label="labels.treatment_void_action"
                    :confirm-title="labels.treatment_void_action"
                    :confirm-message="labels.confirm_delete"
                    :cancel-label="labels.cancel"
                    :minlength="3"
                />
            </template>
        </DataTable>
    </ShadCard>

    <ShadCard as="section" v-if="can.seeProductions" id="productions" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold text-foreground">{{ labels.productions }}</h2>
            <Link
                :href="urls.productions ?? '#'"
                class="rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ labels.production_title }}
            </Link>
        </div>

        <p v-if="page.props.errors?.production" class="mb-3 text-xs font-medium text-destructive" role="alert">
            {{ page.props.errors.production }}
        </p>

        <DataTable :columns="productionColumns" :rows="productions ?? []" :empty="labels.production_empty">
            <template #cell-status="{ row }">
                <template v-if="row.voided">
                    <span class="inline-flex items-center rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground">
                        {{ labels.production_voided }}
                    </span>
                    <div class="text-xs text-muted-foreground">{{ row.void_reason }}</div>
                </template>
                <span v-else class="inline-flex items-center rounded-full bg-success-soft px-2 py-0.5 text-xs font-medium text-success-soft-foreground">
                    {{ labels.active }}
                </span>
            </template>
            <template #cell-actions="{ row }">
                <RowVoidForm
                    v-if="row.void_url"
                    :url="row.void_url"
                    :placeholder="labels.production_void_reason"
                    :action-label="labels.production_void_action"
                    :confirm-title="labels.production_void_action"
                    :confirm-message="labels.confirm_delete"
                    :cancel-label="labels.cancel"
                    :minlength="3"
                />
            </template>
        </DataTable>
    </ShadCard>

    <ShadCard as="section" v-if="can.see_costs && costs" id="costs" class="mb-4 rounded-xl border border-border bg-card p-5 shadow-sm block ring-0 gap-0 overflow-visible">
        <h2 class="text-lg font-semibold text-foreground">{{ labels.costs }}</h2>
        <p class="mb-4 text-sm text-muted-foreground">{{ labels.costs_hint }}</p>

        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.costs_purchase }}</dt>
                <dd class="text-sm text-foreground">{{ costs.purchase }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.costs_transport }}</dt>
                <dd class="text-sm text-foreground">{{ costs.transport }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.costs_feeding }}</dt>
                <dd class="text-sm text-foreground">{{ costs.feeding }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.costs_treatment }}</dt>
                <dd class="text-sm text-foreground">{{ costs.treatment }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.costs_direct_expenses }}</dt>
                <dd class="text-sm text-foreground">{{ costs.direct_expenses }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted-foreground">{{ labels.costs_total }}</dt>
                <dd class="text-sm font-semibold text-foreground">{{ costs.total }}</dd>
            </div>
        </dl>
    </ShadCard>
</template>
