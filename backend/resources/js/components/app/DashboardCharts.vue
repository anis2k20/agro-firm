<script setup lang="ts">
import { computed, ref } from 'vue';
import { ChartNoAxesCombinedIcon } from '@lucide/vue';
import Button from '@/components/ui/button/Button.vue';
import Card from '@/components/ui/card/Card.vue';

interface SimpleSeries {
    labels: string[];
    values: string[];
}

interface IncomeExpenseSeries {
    labels: string[];
    income: string[];
    expense: string[];
}

interface ProductionTrendSeries {
    labels: string[];
    datasets: { kind: string; label: string; data: string[] }[];
}

interface MonthRow {
    label: string;
    sourceIndex: number;
    income: string;
    expense: string;
}

interface ProductionRow {
    label: string;
    sourceIndex: number;
    values: { kind: string; label: string; value: string; datasetIndex: number }[];
}

const props = defineProps<{
    title: string;
    charts: {
        monthly_income_expense?: IncomeExpenseSeries;
        profit_by_sector?: SimpleSeries;
        expense_categories?: SimpleSeries;
        production_trend?: ProductionTrendSeries;
    };
    labels: Record<string, string>;
}>();

const monthWindow = ref<6 | 12>(12);
const selectedSourceIndex = ref<number | null>(null);
const visibleFinancialSeries = ref({ income: true, expense: true });
const visibleProductionSeries = ref<Record<string, boolean>>({});
const monthWindowOptions = [6, 12] as const;
const financialSeries = computed(() => [
    { key: 'income' as const, label: props.labels.income },
    { key: 'expense' as const, label: props.labels.expense },
]);

const chartWidth = 720;
const chartHeight = 232;
const plotLeft = 18;
const plotRight = 704;
const plotTop = 16;
const plotBottom = 190;
const plotWidth = plotRight - plotLeft;
const plotHeight = plotBottom - plotTop;
const gridRatios = [0, 0.25, 0.5, 0.75, 1];
const productionColors = ['var(--primary)', 'var(--success)', 'var(--warning)'];

const incomeExpenseRows = computed<MonthRow[]>(() => {
    const series = props.charts.monthly_income_expense;
    if (!series) return [];

    const startIndex = Math.max(0, series.labels.length - monthWindow.value);
    return series.labels.slice(startIndex).map((label, index) => {
        const sourceIndex = startIndex + index;
        return {
            label,
            sourceIndex,
            income: series.income[sourceIndex] ?? '0.00',
            expense: series.expense[sourceIndex] ?? '0.00',
        };
    });
});

const financialMax = computed(() =>
    Math.max(
        1,
        ...incomeExpenseRows.value.flatMap((row) => [
            visibleFinancialSeries.value.income ? Number(row.income) || 0 : 0,
            visibleFinancialSeries.value.expense ? Number(row.expense) || 0 : 0,
        ]),
    ),
);

const selectedFinancialRow = computed(() => {
    const rows = incomeExpenseRows.value;
    return (
        rows.find((row) => row.sourceIndex === selectedSourceIndex.value) ??
        rows[rows.length - 1] ??
        null
    );
});

const productionRows = computed<ProductionRow[]>(() => {
    const series = props.charts.production_trend;
    if (!series) return [];

    const startIndex = Math.max(0, series.labels.length - monthWindow.value);
    return series.labels.slice(startIndex).map((label, index) => {
        const sourceIndex = startIndex + index;
        return {
            label,
            sourceIndex,
            values: series.datasets.map((dataset, datasetIndex) => ({
                kind: dataset.kind,
                label: dataset.label,
                value: dataset.data[sourceIndex] ?? '0.000',
                datasetIndex,
            })),
        };
    });
});

const selectedProductionRow = computed(() => {
    const rows = productionRows.value;
    return (
        rows.find((row) => row.sourceIndex === selectedSourceIndex.value) ??
        rows[rows.length - 1] ??
        null
    );
});

const visibleProductionDatasets = computed(() => {
    const datasets = props.charts.production_trend?.datasets ?? [];
    return datasets.filter((dataset) => visibleProductionSeries.value[dataset.kind] !== false);
});

const productionMax = computed(() =>
    Math.max(
        1,
        ...productionRows.value.flatMap((row) =>
            row.values
                .filter((item) => visibleProductionSeries.value[item.kind] !== false)
                .map((item) => Number(item.value) || 0),
        ),
    ),
);

function yForValue(value: string | number, max: number): number {
    const amount = Math.max(0, Number(value) || 0);
    return plotBottom - (amount / max) * plotHeight;
}

function xForIndex(index: number, rowCount: number): number {
    return plotLeft + ((index + 0.5) * plotWidth) / Math.max(1, rowCount);
}

function barWidth(rowCount: number): number {
    return Math.min(20, (plotWidth / Math.max(1, rowCount)) * 0.24);
}

function financialBarX(index: number, seriesIndex: number): number {
    const width = barWidth(incomeExpenseRows.value.length);
    return xForIndex(index, incomeExpenseRows.value.length) + (seriesIndex === 0 ? -width - 2 : 2);
}

function financialBarHeight(value: string): number {
    return Math.max(0, (Math.max(0, Number(value) || 0) / financialMax.value) * plotHeight);
}

function productionPath(kind: string): string {
    const points = productionRows.value
        .map((row, index) => {
            const item = row.values.find(
                (value) => value.kind === kind && visibleProductionSeries.value[value.kind] !== false,
            );
            return item ? `${index === 0 ? 'M' : 'L'} ${xForIndex(index, productionRows.value.length)} ${yForValue(item.value, productionMax.value)}` : '';
        })
        .filter(Boolean);

    return points.join(' ');
}

function productionColor(datasetIndex: number): string {
    return productionColors[datasetIndex % productionColors.length] ?? 'var(--primary)';
}

function selectMonth(sourceIndex: number): void {
    selectedSourceIndex.value = sourceIndex;
}

function toggleFinancialSeries(key: 'income' | 'expense'): void {
    visibleFinancialSeries.value = {
        ...visibleFinancialSeries.value,
        [key]: !visibleFinancialSeries.value[key],
    };
}

function toggleProductionSeries(kind: string): void {
    visibleProductionSeries.value = {
        ...visibleProductionSeries.value,
        [kind]: visibleProductionSeries.value[kind] === false,
    };
}

function maxOf(values: string[]): number {
    return Math.max(1, ...values.map((value) => Math.abs(Number(value) || 0)));
}

function width(value: string, max: number): string {
    return `${Math.min(100, Math.round((Math.abs(Number(value) || 0) / max) * 100))}%`;
}

const profitBySector = computed(() => {
    const series = props.charts.profit_by_sector;
    if (!series) return null;
    return {
        max: maxOf(series.values),
        rows: series.labels.map((label, index) => ({
            label,
            value: series.values[index] ?? '0.00',
        })),
    };
});

const expenseCategories = computed(() => {
    const series = props.charts.expense_categories;
    if (!series) return null;
    return {
        max: maxOf(series.values),
        rows: series.labels.map((label, index) => ({
            label,
            value: series.values[index] ?? '0.00',
        })),
    };
});
</script>

<template>
    <section v-if="Object.keys(charts).length > 0" class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        <ChartNoAxesCombinedIcon class="size-5" aria-hidden="true" />
                    </span>
                    <h2 class="text-xl font-semibold tracking-tight text-foreground">{{ title }}</h2>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">{{ labels.chart_hint }}</p>
            </div>

            <div v-if="incomeExpenseRows.length > 0 || productionRows.length > 0" class="flex items-center gap-1 rounded-xl border border-border bg-muted/60 p-1" role="group" :aria-label="labels.period">
                <Button
                    v-for="option in monthWindowOptions"
                    :key="option"
                    type="button"
                    size="sm"
                    :variant="monthWindow === option ? 'secondary' : 'ghost'"
                    :aria-pressed="monthWindow === option"
                    @click="monthWindow = option"
                >
                    {{ labels[`last_${option}_months`] }}
                </Button>
            </div>
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <Card v-if="incomeExpenseRows.length > 0" as="article" class="gap-0 rounded-2xl border border-border/80 bg-card p-5 shadow-sm transition-shadow hover:shadow-md">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-foreground">{{ labels.monthly_income_expense }}</h3>
                        <p v-if="selectedFinancialRow" class="mt-1 text-xs text-muted-foreground" aria-live="polite">
                            {{ selectedFinancialRow.label }}
                            <span v-if="visibleFinancialSeries.income" class="ml-2 font-semibold text-primary">
                                {{ labels.income }} {{ selectedFinancialRow.income }}
                            </span>
                            <span v-if="visibleFinancialSeries.expense" class="ml-2 font-semibold text-destructive">
                                {{ labels.expense }} {{ selectedFinancialRow.expense }}
                            </span>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-1" role="group" :aria-label="labels.financial_series">
                        <Button
                            v-for="series in financialSeries"
                            :key="series.key"
                            type="button"
                            size="sm"
                            :variant="visibleFinancialSeries[series.key] ? 'secondary' : 'ghost'"
                            :aria-pressed="visibleFinancialSeries[series.key]"
                            @click="toggleFinancialSeries(series.key)"
                        >
                            <span
                                class="size-2 rounded-full"
                                :class="series.key === 'income' ? 'bg-primary' : 'bg-destructive'"
                                aria-hidden="true"
                            />
                            {{ series.label }}
                        </Button>
                    </div>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <svg
                        :viewBox="`0 0 ${chartWidth} ${chartHeight}`"
                        class="h-56 min-w-[560px] w-full overflow-visible"
                        role="group"
                        :aria-label="labels.monthly_income_expense"
                    >
                        <g v-for="ratio in gridRatios" :key="ratio" aria-hidden="true">
                            <line
                                :x1="plotLeft"
                                :x2="plotRight"
                                :y1="plotBottom - ratio * plotHeight"
                                :y2="plotBottom - ratio * plotHeight"
                                class="stroke-border/70"
                                stroke-dasharray="3 5"
                            />
                        </g>

                        <g
                            v-for="(row, index) in incomeExpenseRows"
                            :key="row.label"
                            class="cursor-pointer outline-none focus-visible:[&>rect]:stroke-foreground"
                            role="button"
                            tabindex="0"
                            :aria-label="`${row.label}: ${labels.income} ${row.income}, ${labels.expense} ${row.expense}`"
                            :aria-pressed="selectedFinancialRow?.sourceIndex === row.sourceIndex"
                            @click="selectMonth(row.sourceIndex)"
                            @keydown.enter.prevent="selectMonth(row.sourceIndex)"
                            @keydown.space.prevent="selectMonth(row.sourceIndex)"
                        >
                            <rect
                                v-if="visibleFinancialSeries.income"
                                :x="financialBarX(index, 0)"
                                :y="yForValue(row.income, financialMax)"
                                :width="barWidth(incomeExpenseRows.length)"
                                :height="financialBarHeight(row.income)"
                                rx="4"
                                class="fill-primary transition-opacity"
                                :class="selectedFinancialRow?.sourceIndex === row.sourceIndex ? 'opacity-100' : 'opacity-80 hover:opacity-100'"
                            >
                                <title>{{ labels.income }}: {{ row.income }}</title>
                            </rect>
                            <rect
                                v-if="visibleFinancialSeries.expense"
                                :x="financialBarX(index, 1)"
                                :y="yForValue(row.expense, financialMax)"
                                :width="barWidth(incomeExpenseRows.length)"
                                :height="financialBarHeight(row.expense)"
                                rx="4"
                                class="fill-destructive transition-opacity"
                                :class="selectedFinancialRow?.sourceIndex === row.sourceIndex ? 'opacity-100' : 'opacity-75 hover:opacity-100'"
                            >
                                <title>{{ labels.expense }}: {{ row.expense }}</title>
                            </rect>
                            <text
                                v-if="monthWindow === 6 || index % 2 === 0 || index === incomeExpenseRows.length - 1"
                                :x="xForIndex(index, incomeExpenseRows.length)"
                                :y="chartHeight - 8"
                                text-anchor="middle"
                                class="fill-muted-foreground text-[10px]"
                            >
                                {{ row.label }}
                            </text>
                        </g>
                    </svg>
                </div>
            </Card>

            <Card v-if="productionRows.length > 0" as="article" class="gap-0 rounded-2xl border border-border/80 bg-card p-5 shadow-sm transition-shadow hover:shadow-md">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-foreground">{{ labels.production_trend }}</h3>
                        <p class="mt-1 text-xs text-muted-foreground">{{ labels.production_hint }}</p>
                    </div>
                    <div class="flex flex-wrap gap-1" role="group" :aria-label="labels.production_series">
                        <Button
                            v-for="(dataset, datasetIndex) in charts.production_trend?.datasets ?? []"
                            :key="dataset.kind"
                            type="button"
                            size="sm"
                            :variant="visibleProductionSeries[dataset.kind] !== false ? 'secondary' : 'ghost'"
                            :aria-pressed="visibleProductionSeries[dataset.kind] !== false"
                            @click="toggleProductionSeries(dataset.kind)"
                        >
                            <span
                                class="size-2 rounded-full"
                                :style="{ backgroundColor: productionColor(datasetIndex) }"
                                aria-hidden="true"
                            />
                            {{ dataset.label }}
                        </Button>
                    </div>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <svg
                        :viewBox="`0 0 ${chartWidth} ${chartHeight}`"
                        class="h-56 min-w-[560px] w-full overflow-visible"
                        role="group"
                        :aria-label="labels.production_trend"
                    >
                        <g v-for="ratio in gridRatios" :key="ratio" aria-hidden="true">
                            <line
                                :x1="plotLeft"
                                :x2="plotRight"
                                :y1="plotBottom - ratio * plotHeight"
                                :y2="plotBottom - ratio * plotHeight"
                                class="stroke-border/70"
                                stroke-dasharray="3 5"
                            />
                        </g>

                        <path
                            v-for="(dataset, datasetIndex) in visibleProductionDatasets"
                            :key="dataset.kind"
                            :d="productionPath(dataset.kind)"
                            fill="none"
                            :stroke="productionColor(charts.production_trend?.datasets.findIndex((item) => item.kind === dataset.kind) ?? datasetIndex)"
                            stroke-width="3"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="transition-all"
                        />

                        <g
                            v-for="(row, index) in productionRows"
                            :key="row.label"
                            role="group"
                            :aria-label="row.label"
                        >
                            <circle
                                v-for="item in row.values.filter((value) => visibleProductionSeries[value.kind] !== false)"
                                :key="item.kind"
                                :cx="xForIndex(index, productionRows.length)"
                                :cy="yForValue(item.value, productionMax)"
                                :r="selectedProductionRow?.sourceIndex === row.sourceIndex ? 5 : 3.5"
                                :fill="productionColor(item.datasetIndex)"
                                class="cursor-pointer stroke-card stroke-2 transition-all hover:opacity-80 focus-visible:opacity-80"
                                role="button"
                                tabindex="0"
                                :aria-label="`${row.label}: ${item.label} ${item.value}`"
                                @click="selectMonth(row.sourceIndex)"
                                @keydown.enter.prevent="selectMonth(row.sourceIndex)"
                                @keydown.space.prevent="selectMonth(row.sourceIndex)"
                            >
                                <title>{{ item.label }}: {{ item.value }}</title>
                            </circle>
                            <text
                                v-if="monthWindow === 6 || index % 2 === 0 || index === productionRows.length - 1"
                                :x="xForIndex(index, productionRows.length)"
                                :y="chartHeight - 8"
                                text-anchor="middle"
                                class="fill-muted-foreground text-[10px]"
                            >
                                {{ row.label }}
                            </text>
                        </g>
                    </svg>
                </div>

                <div
                    v-if="productionRows.length > 0"
                    class="mt-2 flex flex-wrap gap-x-4 gap-y-1 border-t border-border pt-3 text-xs text-muted-foreground"
                    aria-live="polite"
                >
                    <span v-if="selectedProductionRow" class="font-medium text-foreground">
                        {{ selectedProductionRow.label }}
                    </span>
                    <span
                        v-for="item in selectedProductionRow?.values.filter((value) => visibleProductionSeries[value.kind] !== false) ?? []"
                        :key="item.kind"
                        class="tabular-nums"
                    >
                        {{ item.label }} <strong class="text-foreground">{{ item.value }}</strong>
                    </span>
                </div>
            </Card>

            <Card v-if="profitBySector" as="article" class="gap-0 rounded-2xl border border-border/80 bg-card p-5 shadow-sm transition-shadow hover:shadow-md">
                <h3 class="font-semibold text-foreground">{{ labels.profit_by_sector }}</h3>
                <p class="mt-1 text-xs text-muted-foreground">{{ labels.profit_hint }}</p>
                <div class="mt-5 space-y-4">
                    <p v-if="profitBySector.rows.length === 0" class="text-sm text-muted-foreground">—</p>
                    <div v-for="row in profitBySector.rows" :key="row.label" class="space-y-1.5">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="truncate text-muted-foreground">{{ row.label }}</span>
                            <span class="shrink-0 font-semibold tabular-nums text-foreground">{{ row.value }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-primary transition-[width] duration-700 ease-out"
                                :style="{ width: width(row.value, profitBySector.max) }"
                                :title="`${row.label}: ${row.value}`"
                            />
                        </div>
                    </div>
                </div>
            </Card>

            <Card v-if="expenseCategories" as="article" class="gap-0 rounded-2xl border border-border/80 bg-card p-5 shadow-sm transition-shadow hover:shadow-md">
                <h3 class="font-semibold text-foreground">{{ labels.expense_categories }}</h3>
                <p class="mt-1 text-xs text-muted-foreground">{{ labels.expense_hint }}</p>
                <div class="mt-5 space-y-4">
                    <p v-if="expenseCategories.rows.length === 0" class="text-sm text-muted-foreground">—</p>
                    <div v-for="row in expenseCategories.rows" :key="row.label" class="space-y-1.5">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="truncate text-muted-foreground">{{ row.label }}</span>
                            <span class="shrink-0 font-semibold tabular-nums text-foreground">{{ row.value }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-warning transition-[width] duration-700 ease-out"
                                :style="{ width: width(row.value, expenseCategories.max) }"
                                :title="`${row.label}: ${row.value}`"
                            />
                        </div>
                    </div>
                </div>
            </Card>
        </div>
    </section>
</template>
