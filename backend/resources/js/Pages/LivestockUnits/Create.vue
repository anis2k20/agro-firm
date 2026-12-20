<script setup lang="ts">
import ShadButton from '@/components/ui/button/Button.vue';
import ShadCard from '@/components/ui/card/Card.vue';
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import FormField from '@/components/app/FormField.vue';
import TextInput from '@/components/app/TextInput.vue';
import TextArea from '@/components/app/TextArea.vue';
import Select from '@/components/app/Select.vue';

defineOptions({ layout: AdminLayout });

interface StockingRow {
    species_id: string;
    quantity: string;
    avg_weight_g: string;
    stocked_on: string;
}

interface UnitForm {
    code: string;
    tracking_mode: string;
    species_id: string;
    breed_id: string;
    shed_id: string;
    pond_id: string;
    tag_no: string;
    sex: string;
    dob: string;
    dam_id: string;
    started_on: string;
    notes: string;
    stockings: StockingRow[];
}

const props = defineProps<{
    title: string;
    hint: string;
    options: {
        tracking_modes: Record<string, string>;
        species: Record<string, string>;
        breeds: Record<string, string>;
        sheds: Record<string, string>;
        ponds: Record<string, string>;
        dams: Record<string, string>;
        sexes: Record<string, string>;
    };
    today: string;
    defaults: { tracking_mode: string; started_on: string };
    urls: { store: string; index: string };
    labels: Record<string, string>;
}>();

const form = useForm<UnitForm>({
    code: '',
    tracking_mode: props.defaults.tracking_mode,
    species_id: '',
    breed_id: '',
    shed_id: '',
    pond_id: '',
    tag_no: '',
    sex: '',
    dob: '',
    dam_id: '',
    started_on: props.defaults.started_on,
    notes: '',
    stockings: [
        {
            species_id: '',
            quantity: '',
            avg_weight_g: '',
            stocked_on: props.defaults.started_on,
        },
    ],
});

const isPondCycle = computed(() => form.tracking_mode === 'pond_cycle');

const errors = computed<Record<string, string | undefined>>(
    () => form.errors as unknown as Record<string, string | undefined>,
);

function errorFor(key: string): string | undefined {
    return errors.value[key];
}

function toOptions(map: Record<string, string>): { value: string; label: string }[] {
    return Object.entries(map).map(([value, label]) => ({ value, label }));
}

const trackingModeOptions = computed(() => toOptions(props.options.tracking_modes));
const speciesOptions = computed(() => toOptions(props.options.species));
const breedOptions = computed(() => toOptions(props.options.breeds));
const shedOptions = computed(() => toOptions(props.options.sheds));
const pondOptions = computed(() => toOptions(props.options.ponds));
const damOptions = computed(() => toOptions(props.options.dams));
const sexOptions = computed(() => toOptions(props.options.sexes));

function addStocking(): void {
    form.stockings.push({
        species_id: '',
        quantity: '',
        avg_weight_g: '',
        stocked_on: form.started_on || props.defaults.started_on,
    });
}

function removeStocking(index: number): void {
    form.stockings.splice(index, 1);
}

function submit(): void {
    form.transform((data) => {
        if (data.tracking_mode === 'pond_cycle') {
            return data;
        }

        const payload: Partial<UnitForm> = { ...data };
        delete payload.stockings;

        return payload;
    });

    form.post(props.urls.store, { preserveScroll: true });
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

    <p class="mb-4 text-sm text-muted-foreground">{{ hint }}</p>

    <ShadCard as="div" class="max-w-4xl rounded-xl border border-border bg-card p-6 shadow-sm block ring-0 gap-0 overflow-visible">
        <form class="space-y-5" novalidate @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <FormField :label="labels.code" for-id="code" :error="form.errors.code" required>
                    <TextInput
                        id="code"
                        v-model="form.code"
                        name="code"
                        maxlength="30"
                        required
                        :invalid="Boolean(form.errors.code)"
                    />
                </FormField>

                <FormField :label="labels.tracking_mode" for-id="tracking_mode" :error="form.errors.tracking_mode" required>
                    <Select
                        id="tracking_mode"
                        v-model="form.tracking_mode"
                        name="tracking_mode"
                        :options="trackingModeOptions"
                        :invalid="Boolean(form.errors.tracking_mode)"
                    />
                </FormField>

                <FormField :label="labels.species" for-id="species_id" :error="form.errors.species_id">
                    <Select
                        id="species_id"
                        v-model="form.species_id"
                        name="species_id"
                        :options="speciesOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.species_id)"
                    />
                </FormField>

                <FormField :label="labels.breed" for-id="breed_id" :error="form.errors.breed_id">
                    <Select
                        id="breed_id"
                        v-model="form.breed_id"
                        name="breed_id"
                        :options="breedOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.breed_id)"
                    />
                </FormField>

                <FormField :label="labels.shed" for-id="shed_id" :error="form.errors.shed_id">
                    <Select
                        id="shed_id"
                        v-model="form.shed_id"
                        name="shed_id"
                        :options="shedOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.shed_id)"
                    />
                </FormField>

                <FormField :label="labels.pond" for-id="pond_id" :error="form.errors.pond_id">
                    <Select
                        id="pond_id"
                        v-model="form.pond_id"
                        name="pond_id"
                        :options="pondOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.pond_id)"
                    />
                </FormField>

                <FormField :label="labels.tag_no" for-id="tag_no" :error="form.errors.tag_no">
                    <TextInput
                        id="tag_no"
                        v-model="form.tag_no"
                        name="tag_no"
                        maxlength="40"
                        :invalid="Boolean(form.errors.tag_no)"
                    />
                </FormField>

                <FormField :label="labels.sex" for-id="sex" :error="form.errors.sex">
                    <Select
                        id="sex"
                        v-model="form.sex"
                        name="sex"
                        :options="sexOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.sex)"
                    />
                </FormField>

                <FormField :label="labels.dob" for-id="dob" :error="form.errors.dob">
                    <TextInput
                        id="dob"
                        v-model="form.dob"
                        type="date"
                        name="dob"
                        :max="today"
                        :invalid="Boolean(form.errors.dob)"
                    />
                </FormField>

                <FormField :label="labels.dam" for-id="dam_id" :error="form.errors.dam_id">
                    <Select
                        id="dam_id"
                        v-model="form.dam_id"
                        name="dam_id"
                        :options="damOptions"
                        :placeholder="labels.none"
                        :invalid="Boolean(form.errors.dam_id)"
                    />
                </FormField>

                <FormField :label="labels.started_on" for-id="started_on" :error="form.errors.started_on" required>
                    <TextInput
                        id="started_on"
                        v-model="form.started_on"
                        type="date"
                        name="started_on"
                        :max="today"
                        required
                        :invalid="Boolean(form.errors.started_on)"
                    />
                </FormField>

                <div class="sm:col-span-2 lg:col-span-3">
                    <FormField :label="labels.notes" for-id="notes" :error="form.errors.notes">
                        <TextArea
                            id="notes"
                            v-model="form.notes"
                            name="notes"
                            :rows="3"
                            maxlength="2000"
                            :invalid="Boolean(form.errors.notes)"
                        />
                    </FormField>
                </div>
            </div>

            <section v-show="isPondCycle" class="space-y-3 rounded-lg border border-border bg-muted/40 p-4">
                <div>
                    <h2 class="text-base font-semibold text-foreground">{{ labels.stockings }}</h2>
                    <p class="text-xs text-muted-foreground">{{ labels.stockings_hint }}</p>
                </div>

                <p v-if="errorFor('stockings')" class="text-xs font-medium text-destructive" role="alert">
                    {{ errorFor('stockings') }}
                </p>

                <div
                    v-for="(row, index) in form.stockings"
                    :key="index"
                    class="grid gap-3 rounded-lg border border-border bg-card p-3 sm:grid-cols-2 lg:grid-cols-5"
                >
                    <FormField
                        :label="`${labels.stocking_species} #${index + 1}`"
                        :for-id="`stocking-species-${index}`"
                        :error="errorFor(`stockings.${index}.species_id`)"
                        required
                    >
                        <Select
                            :id="`stocking-species-${index}`"
                            v-model="row.species_id"
                            :options="speciesOptions"
                            :placeholder="labels.none"
                            :disabled="!isPondCycle"
                            :invalid="Boolean(errorFor(`stockings.${index}.species_id`))"
                        />
                    </FormField>

                    <FormField
                        :label="labels.stocking_quantity"
                        :for-id="`stocking-quantity-${index}`"
                        :error="errorFor(`stockings.${index}.quantity`)"
                        required
                    >
                        <TextInput
                            :id="`stocking-quantity-${index}`"
                            v-model="row.quantity"
                            type="number"
                            min="1"
                            step="1"
                            inputmode="numeric"
                            :disabled="!isPondCycle"
                            required
                            :invalid="Boolean(errorFor(`stockings.${index}.quantity`))"
                        />
                    </FormField>

                    <FormField
                        :label="labels.avg_weight_g"
                        :for-id="`stocking-weight-${index}`"
                        :error="errorFor(`stockings.${index}.avg_weight_g`)"
                    >
                        <TextInput
                            :id="`stocking-weight-${index}`"
                            v-model="row.avg_weight_g"
                            type="number"
                            min="0"
                            step="0.01"
                            inputmode="decimal"
                            :disabled="!isPondCycle"
                            :invalid="Boolean(errorFor(`stockings.${index}.avg_weight_g`))"
                        />
                    </FormField>

                    <FormField
                        :label="labels.stocked_on"
                        :for-id="`stocking-date-${index}`"
                        :error="errorFor(`stockings.${index}.stocked_on`)"
                        required
                    >
                        <TextInput
                            :id="`stocking-date-${index}`"
                            v-model="row.stocked_on"
                            type="date"
                            :max="today"
                            :disabled="!isPondCycle"
                            required
                            :invalid="Boolean(errorFor(`stockings.${index}.stocked_on`))"
                        />
                    </FormField>

                    <div class="flex items-end">
                        <ShadButton
                            type="button"
                            class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent disabled:opacity-60"
                            :disabled="!isPondCycle"
                            @click="removeStocking(index)"
                        >
                            {{ labels.delete }}
                        </ShadButton>
                    </div>
                </div>

                <div>
                    <ShadButton
                        type="button"
                        class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
                        @click="addStocking"
                    >
                        {{ labels.add_stocking }}
                    </ShadButton>
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-2 pt-2">
                <ShadButton
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="form.processing"
                    :aria-busy="form.processing ? 'true' : 'false'"
                >
                    {{ labels.save }}
                </ShadButton>
                <Link
                    :href="urls.index"
                    class="rounded-lg border border-border bg-card px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
                >
                    {{ labels.cancel }}
                </Link>
            </div>
        </form>
    </ShadCard>
</template>
