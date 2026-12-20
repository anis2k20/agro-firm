<script setup lang="ts">
import { computed } from 'vue';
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

function maxOf(values: string[]): number {
    return Math.max(1, ...values.map((value) => Math.abs(Number(value) || 0)));
}

function width(value: string, max: number): string {
    return `${Math.min(100, Math.round((Math.abs(Number(value) || 0) / max) * 100))}%`;
}

const incomeExpense = computed(() => {
    const series = props.charts.monthly_income_expense;
    if (!series) return null;
    const max = Math.max(maxOf(series.income), maxOf(series.expense));
    return {
        max,
        rows: series.labels.map((label, index) => ({
            label,
            income: series.income[index] ?? '0.00',
            expense: series.expense[index] ?? '0.00',
        })),
    };
});

const profitBySector = computed(() => {
    const series = props.charts.profit_by_sector;
    if (!series) return null;
    const max = maxOf(series.values);
    return {
        max,
        rows: series.labels.map((label, index) => ({
            label,
            value: series.values[index] ?? '0.00',
        })),
    };
});

const expenseCategories = computed(() => {
    const series = props.charts.expense_categories;
    if (!series) return null;
    const max = maxOf(series.values);
    return {
        max,
        rows: series.labels.map((label, index) => ({
            label,
            value: series.values[index] ?? '0.00',
        })),
    };
});

const productionTrend = computed(() => {
    const series = props.charts.production_trend;
    if (!series) return null;
    const max = maxOf(series.datasets.flatMap((dataset) => dataset.data));
    return {
        max,
        rows: series.labels.map((label, index) => ({
            label,
            values: series.datasets.map((dataset) => ({
                kind: dataset.kind,
                label: dataset.label,
                value: dataset.data[index] ?? '0.000',
            })),
        })),
    };
});
</script>

<template>
    <section class="space-y-4">
        <h2 class="text-lg font-semibold text-foreground">{{ title }}</h2>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card as="article" v-if="incomeExpense" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
                <h3 class="text-sm font-semibold text-foreground">{{ labels.monthly_income_expense }}</h3>
                <div class="mt-3 space-y-2" role="img" :aria-label="labels.monthly_income_expense">
                    <div v-for="row in incomeExpense.rows" :key="row.label" class="space-y-1">
                        <p class="text-xs text-muted-foreground">{{ row.label }}</p>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="w-16 shrink-0 text-muted-foreground">{{ labels.income }}</span>
                            <div class="h-2 flex-1 rounded bg-muted">
                                <div class="h-2 rounded bg-primary" :style="{ width: width(row.income, incomeExpense.max) }" />
                            </div>
                            <span class="w-24 text-right tabular-nums">{{ row.income }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="w-16 shrink-0 text-muted-foreground">{{ labels.expense }}</span>
                            <div class="h-2 flex-1 rounded bg-muted">
                                <div class="h-2 rounded bg-destructive" :style="{ width: width(row.expense, incomeExpense.max) }" />
                            </div>
                            <span class="w-24 text-right tabular-nums">{{ row.expense }}</span>
                        </div>
                    </div>
                </div>
            </Card>

            <Card as="article" v-if="profitBySector" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
                <h3 class="text-sm font-semibold text-foreground">{{ labels.profit_by_sector }}</h3>
                <div class="mt-3 space-y-2" role="img" :aria-label="labels.profit_by_sector">
                    <p v-if="profitBySector.rows.length === 0" class="text-sm text-muted-foreground">—</p>
                    <div v-for="row in profitBySector.rows" :key="row.label" class="flex items-center gap-2 text-xs">
                        <span class="w-24 shrink-0 text-muted-foreground">{{ row.label }}</span>
                        <div class="h-2 flex-1 rounded bg-muted">
                            <div class="h-2 rounded bg-primary" :style="{ width: width(row.value, profitBySector.max) }" />
                        </div>
                        <span class="w-24 text-right tabular-nums">{{ row.value }}</span>
                    </div>
                </div>
            </Card>

            <Card as="article" v-if="expenseCategories" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
                <h3 class="text-sm font-semibold text-foreground">{{ labels.expense_categories }}</h3>
                <div class="mt-3 space-y-2" role="img" :aria-label="labels.expense_categories">
                    <p v-if="expenseCategories.rows.length === 0" class="text-sm text-muted-foreground">—</p>
                    <div v-for="row in expenseCategories.rows" :key="row.label" class="flex items-center gap-2 text-xs">
                        <span class="w-24 shrink-0 text-muted-foreground">{{ row.label }}</span>
                        <div class="h-2 flex-1 rounded bg-muted">
                            <div class="h-2 rounded bg-secondary" :style="{ width: width(row.value, expenseCategories.max) }" />
                        </div>
                        <span class="w-24 text-right tabular-nums">{{ row.value }}</span>
                    </div>
                </div>
            </Card>

            <Card as="article" v-if="productionTrend" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
                <h3 class="text-sm font-semibold text-foreground">{{ labels.production_trend }}</h3>
                <div class="mt-3 space-y-3" role="img" :aria-label="labels.production_trend">
                    <div v-for="row in productionTrend.rows" :key="row.label" class="space-y-1">
                        <p class="text-xs text-muted-foreground">{{ row.label }}</p>
                        <div
                            v-for="item in row.values"
                            :key="item.kind"
                            class="flex items-center gap-2 text-xs"
                        >
                            <span class="w-16 shrink-0 text-muted-foreground">{{ item.label }}</span>
                            <div class="h-2 flex-1 rounded bg-muted">
                                <div class="h-2 rounded bg-primary" :style="{ width: width(item.value, productionTrend.max) }" />
                            </div>
                            <span class="w-24 text-right tabular-nums">{{ item.value }}</span>
                        </div>
                    </div>
                </div>
            </Card>
        </div>
    </section>
</template>
