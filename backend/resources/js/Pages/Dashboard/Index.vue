<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import DashboardCharts from '@/components/app/DashboardCharts.vue';
import Card from '@/components/ui/card/Card.vue';
import type { AppPageProps } from '@/types';

defineOptions({ layout: AdminLayout });

interface DashboardCards {
    today_sales?: string;
    today_collections?: string;
    total_due?: string;
    today_expenses?: string;
    production_today: { egg: string; milk: string };
    deaths_7_days: string;
    low_stock: {
        count: number;
        items: { id: number; name: string; quantity: string; reorder_level: string; unit_label: string }[];
    };
    vaccines: { overdue: number; upcoming: number };
}

interface DashboardLabels {
    subtitle: string;
    welcome: string;
    role: string;
    modules: string;
    cards_title: string;
    cards: Record<string, string>;
    reorder_level: string;
    vaccine_reminders: string;
    no_vaccine_reminders: string;
    charts: Record<string, string>;
}

const props = defineProps<{
    title: string;
    roleLabel: string;
    dashboard: {
        cards: DashboardCards;
        vaccine_reminders: { id: number; title: string; unit_code: string; due_on: string | null; status: string }[];
        charts: Record<string, unknown>;
        include_money: boolean;
    };
    canSeeMoney: boolean;
    labels: DashboardLabels;
    moduleLinks: { label: string; href: string }[];
}>();

const page = usePage<AppPageProps>();
const userName = computed(() => page.props.auth.user?.name ?? '');
const welcomeText = computed(() => props.labels.welcome.replace(':name', userName.value));
const roleText = computed(() => props.labels.role.replace(':role', props.roleLabel));
const cards = computed(() => props.dashboard.cards);

function reorderText(level: string): string {
    return props.labels.reorder_level.replace(':level', level);
}
</script>

<template>
    <Head :title="title" />

    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-foreground">{{ title }}</h1>
        <p class="mt-1 text-sm text-muted-foreground">{{ labels.subtitle }}</p>
    </div>

    <Card as="section" class="mb-6 rounded-xl border border-border bg-card p-6 shadow-sm ring-0">
        <h2 class="text-lg font-semibold text-foreground">{{ welcomeText }}</h2>
        <p class="mt-1 text-sm text-muted-foreground">{{ roleText }}</p>
    </Card>

    <Card as="section" class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" :aria-label="labels.cards_title">
        <Card as="article" v-if="canSeeMoney && cards.today_sales !== undefined" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
            <span class="block text-sm text-muted-foreground">{{ labels.cards.today_sales }}</span>
            <strong class="mt-1 block text-2xl font-semibold tabular-nums text-foreground">{{ cards.today_sales }}</strong>
        </Card>
        <Card as="article" v-if="canSeeMoney && cards.today_collections !== undefined" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
            <span class="block text-sm text-muted-foreground">{{ labels.cards.today_collections }}</span>
            <strong class="mt-1 block text-2xl font-semibold tabular-nums text-foreground">{{ cards.today_collections }}</strong>
        </Card>
        <Card as="article" v-if="canSeeMoney && cards.total_due !== undefined" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
            <span class="block text-sm text-muted-foreground">{{ labels.cards.total_due }}</span>
            <strong class="mt-1 block text-2xl font-semibold tabular-nums text-foreground">{{ cards.total_due }}</strong>
        </Card>
        <Card as="article" v-if="canSeeMoney && cards.today_expenses !== undefined" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
            <span class="block text-sm text-muted-foreground">{{ labels.cards.today_expenses }}</span>
            <strong class="mt-1 block text-2xl font-semibold tabular-nums text-foreground">{{ cards.today_expenses }}</strong>
        </Card>

        <Card as="article" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
            <span class="block text-sm text-muted-foreground">{{ labels.cards.production_today }}</span>
            <div class="mt-2 flex flex-wrap gap-4">
                <span class="flex flex-col">
                    <span class="text-xs text-muted-foreground">{{ labels.cards.egg }}</span>
                    <strong class="text-lg font-semibold tabular-nums text-foreground">{{ cards.production_today.egg }}</strong>
                </span>
                <span class="flex flex-col">
                    <span class="text-xs text-muted-foreground">{{ labels.cards.milk }}</span>
                    <strong class="text-lg font-semibold tabular-nums text-foreground">{{ cards.production_today.milk }}</strong>
                </span>
            </div>
        </Card>

        <Card as="article" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
            <span class="block text-sm text-muted-foreground">{{ labels.cards.deaths_7_days }}</span>
            <strong class="mt-1 block text-2xl font-semibold tabular-nums text-foreground">{{ cards.deaths_7_days }}</strong>
        </Card>

        <Card as="article" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
            <span class="block text-sm text-muted-foreground">{{ labels.cards.low_stock }}</span>
            <strong class="mt-1 block text-2xl font-semibold tabular-nums text-foreground">{{ cards.low_stock.count }}</strong>
            <ul v-if="cards.low_stock.items.length > 0" class="mt-2 space-y-1 text-xs text-muted-foreground">
                <li v-for="item in cards.low_stock.items" :key="item.id">
                    {{ item.name }} — {{ item.quantity }} {{ item.unit_label }} ({{ reorderText(item.reorder_level) }})
                </li>
            </ul>
        </Card>

        <Card as="article" class="rounded-xl border border-border bg-card p-4 shadow-sm ring-0">
            <span class="block text-sm text-muted-foreground">{{ labels.cards.vaccines }}</span>
            <div class="mt-2 flex flex-wrap gap-4">
                <span class="flex flex-col">
                    <span class="text-xs text-muted-foreground">{{ labels.cards.overdue }}</span>
                    <strong class="text-lg font-semibold tabular-nums text-foreground">{{ cards.vaccines.overdue }}</strong>
                </span>
                <span class="flex flex-col">
                    <span class="text-xs text-muted-foreground">{{ labels.cards.upcoming }}</span>
                    <strong class="text-lg font-semibold tabular-nums text-foreground">{{ cards.vaccines.upcoming }}</strong>
                </span>
            </div>
        </Card>
    </Card>

    <Card as="section" class="mb-6 rounded-xl border border-border bg-card p-6 shadow-sm ring-0">
        <h2 class="text-lg font-semibold text-foreground">{{ labels.vaccine_reminders }}</h2>
        <p v-if="dashboard.vaccine_reminders.length === 0" class="mt-2 text-sm text-muted-foreground">
            {{ labels.no_vaccine_reminders }}
        </p>
        <ul v-else class="mt-3 space-y-2">
            <li
                v-for="reminder in dashboard.vaccine_reminders"
                :key="reminder.id"
                class="flex flex-wrap items-center gap-2 text-sm text-foreground"
            >
                <span
                    class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="
                        reminder.status === 'overdue'
                            ? 'bg-warning-soft text-warning-soft-foreground'
                            : 'bg-muted text-muted-foreground'
                    "
                >
                    {{ labels.cards[reminder.status] }}
                </span>
                <span>{{ reminder.title }} — {{ reminder.unit_code }} — {{ reminder.due_on }}</span>
            </li>
        </ul>
    </Card>

    <DashboardCharts
        class="mb-6"
        :title="labels.charts.title"
        :charts="dashboard.charts"
        :labels="labels.charts"
    />

    <Card as="section" class="rounded-xl border border-border bg-card p-6 shadow-sm ring-0">
        <h2 class="text-lg font-semibold text-foreground">{{ labels.modules }}</h2>
        <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="link in moduleLinks"
                :key="link.href"
                :href="link.href"
                class="rounded-lg border border-border px-3 py-2 text-sm font-medium text-foreground hover:bg-accent"
            >
                {{ link.label }}
            </Link>
        </div>
    </Card>
</template>
