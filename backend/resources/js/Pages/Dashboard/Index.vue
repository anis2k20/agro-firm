<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ActivityIcon,
    ArrowUpRightIcon,
    ChartNoAxesCombinedIcon,
    CircleDollarSignIcon,
    PackageIcon,
    SproutIcon,
    SyringeIcon,
    WalletIcon,
} from '@lucide/vue';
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
    modules_hint: string;
    cards_title: string;
    cards: Record<string, string>;
    reorder_level: string;
    vaccine_reminders: string;
    vaccine_hint: string;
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

    <div class="space-y-7">
        <Card
            as="section"
            class="relative isolate mb-0 overflow-hidden rounded-2xl border-0 bg-primary p-6 text-primary-foreground shadow-sm sm:p-8"
        >
            <div class="pointer-events-none absolute -right-10 -top-20 -z-10 size-64 rounded-full border border-primary-foreground/10" />
            <div class="pointer-events-none absolute -right-1 -top-12 -z-10 size-44 rounded-full border border-primary-foreground/10" />
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <p class="text-sm font-medium text-primary-foreground/75">{{ title }}</p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{{ welcomeText }}</h1>
                    <p class="mt-2 text-sm text-primary-foreground/80">{{ labels.subtitle }}</p>
                    <span class="mt-5 inline-flex items-center gap-2 rounded-full border border-primary-foreground/20 bg-primary-foreground/10 px-3 py-1.5 text-xs font-medium">
                        <span class="size-1.5 rounded-full bg-primary-foreground" aria-hidden="true" />
                        {{ roleText }}
                    </span>
                </div>
                <span class="flex size-14 items-center justify-center rounded-2xl border border-primary-foreground/15 bg-primary-foreground/10">
                    <SproutIcon class="size-7" aria-hidden="true" />
                </span>
            </div>
        </Card>

        <section class="space-y-3 mt-3" :aria-label="labels.cards_title">
            <div class="flex items-center gap-2">
                <span class="size-1.5 rounded-full bg-primary" aria-hidden="true" />
                <h2 class="text-base font-semibold text-foreground">{{ labels.cards_title }}</h2>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <Card
                    v-if="canSeeMoney && cards.today_sales !== undefined"
                    as="article"
                    class="rounded-2xl border border-border/80 bg-card p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="block text-sm text-muted-foreground">{{ labels.cards.today_sales }}</span>
                            <strong class="mt-2 block text-2xl font-semibold tabular-nums tracking-tight text-foreground">{{ cards.today_sales }}</strong>
                        </div>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <CircleDollarSignIcon class="size-5" aria-hidden="true" />
                        </span>
                    </div>
                </Card>

                <Card
                    v-if="canSeeMoney && cards.today_collections !== undefined"
                    as="article"
                    class="rounded-2xl border border-border/80 bg-card p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="block text-sm text-muted-foreground">{{ labels.cards.today_collections }}</span>
                            <strong class="mt-2 block text-2xl font-semibold tabular-nums tracking-tight text-foreground">{{ cards.today_collections }}</strong>
                        </div>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-info/10 text-info">
                            <WalletIcon class="size-5" aria-hidden="true" />
                        </span>
                    </div>
                </Card>

                <Card
                    v-if="canSeeMoney && cards.total_due !== undefined"
                    as="article"
                    class="rounded-2xl border border-border/80 bg-card p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="block text-sm text-muted-foreground">{{ labels.cards.total_due }}</span>
                            <strong class="mt-2 block text-2xl font-semibold tabular-nums tracking-tight text-foreground">{{ cards.total_due }}</strong>
                        </div>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-warning/10 text-warning">
                            <ChartNoAxesCombinedIcon class="size-5" aria-hidden="true" />
                        </span>
                    </div>
                </Card>

                <Card
                    v-if="canSeeMoney && cards.today_expenses !== undefined"
                    as="article"
                    class="rounded-2xl border border-border/80 bg-card p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="block text-sm text-muted-foreground">{{ labels.cards.today_expenses }}</span>
                            <strong class="mt-2 block text-2xl font-semibold tabular-nums tracking-tight text-foreground">{{ cards.today_expenses }}</strong>
                        </div>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-destructive/10 text-destructive">
                            <WalletIcon class="size-5" aria-hidden="true" />
                        </span>
                    </div>
                </Card>

                <Card
                    as="article"
                    class="rounded-2xl border border-border/80 bg-card p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-sm text-muted-foreground">{{ labels.cards.production_today }}</span>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <SproutIcon class="size-5" aria-hidden="true" />
                        </span>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-6">
                        <span class="flex flex-col">
                            <span class="text-xs text-muted-foreground">{{ labels.cards.egg }}</span>
                            <strong class="mt-0.5 text-lg font-semibold tabular-nums text-foreground">{{ cards.production_today.egg }}</strong>
                        </span>
                        <span class="flex flex-col">
                            <span class="text-xs text-muted-foreground">{{ labels.cards.milk }}</span>
                            <strong class="mt-0.5 text-lg font-semibold tabular-nums text-foreground">{{ cards.production_today.milk }}</strong>
                        </span>
                    </div>
                </Card>

                <Card
                    as="article"
                    class="rounded-2xl border border-border/80 bg-card p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="block text-sm text-muted-foreground">{{ labels.cards.deaths_7_days }}</span>
                            <strong class="mt-2 block text-2xl font-semibold tabular-nums tracking-tight text-foreground">{{ cards.deaths_7_days }}</strong>
                        </div>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-destructive/10 text-destructive">
                            <ActivityIcon class="size-5" aria-hidden="true" />
                        </span>
                    </div>
                </Card>

                <Card
                    as="article"
                    class="rounded-2xl border border-border/80 bg-card p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="block text-sm text-muted-foreground">{{ labels.cards.low_stock }}</span>
                            <strong class="mt-2 block text-2xl font-semibold tabular-nums tracking-tight text-foreground">{{ cards.low_stock.count }}</strong>
                        </div>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-warning/10 text-warning">
                            <PackageIcon class="size-5" aria-hidden="true" />
                        </span>
                    </div>
                    <ul v-if="cards.low_stock.items.length > 0" class="mt-3 space-y-2 border-t border-border pt-3 text-xs text-muted-foreground">
                        <li v-for="item in cards.low_stock.items" :key="item.id" class="flex justify-between gap-2">
                            <span class="min-w-0">
                                <span class="block truncate">{{ item.name }}</span>
                                <span class="mt-0.5 block text-[11px]">{{ reorderText(item.reorder_level) }}</span>
                            </span>
                            <span class="shrink-0 self-center tabular-nums">{{ item.quantity }} {{ item.unit_label }}</span>
                        </li>
                    </ul>
                </Card>

                <Card
                    as="article"
                    class="rounded-2xl border border-border/80 bg-card p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="text-sm text-muted-foreground">{{ labels.cards.vaccines }}</span>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-info/10 text-info">
                            <SyringeIcon class="size-5" aria-hidden="true" />
                        </span>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-6">
                        <span class="flex flex-col">
                            <span class="text-xs text-muted-foreground">{{ labels.cards.overdue }}</span>
                            <strong class="mt-0.5 text-lg font-semibold tabular-nums text-destructive">{{ cards.vaccines.overdue }}</strong>
                        </span>
                        <span class="flex flex-col">
                            <span class="text-xs text-muted-foreground">{{ labels.cards.upcoming }}</span>
                            <strong class="mt-0.5 text-lg font-semibold tabular-nums text-foreground">{{ cards.vaccines.upcoming }}</strong>
                        </span>
                    </div>
                </Card>
            </div>
        </section>

        <Card as="section" class="rounded-2xl border border-border/80 bg-card p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-warning/10 text-warning">
                        <SyringeIcon class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-foreground">{{ labels.vaccine_reminders }}</h2>
                        <p class="text-xs text-muted-foreground">{{ labels.vaccine_hint }}</p>
                    </div>
                </div>
                <div class="flex gap-2 text-xs">
                    <span class="rounded-full bg-destructive/10 px-2.5 py-1 font-medium text-destructive">
                        {{ labels.cards.overdue }} · {{ cards.vaccines.overdue }}
                    </span>
                    <span class="rounded-full bg-primary/10 px-2.5 py-1 font-medium text-primary">
                        {{ labels.cards.upcoming }} · {{ cards.vaccines.upcoming }}
                    </span>
                </div>
            </div>
            <p v-if="dashboard.vaccine_reminders.length === 0" class="mt-4 rounded-xl bg-muted/50 px-4 py-5 text-center text-sm text-muted-foreground">
                {{ labels.no_vaccine_reminders }}
            </p>
            <ul v-else class="mt-4 grid gap-2 sm:grid-cols-2">
                <li
                    v-for="reminder in dashboard.vaccine_reminders"
                    :key="reminder.id"
                    class="flex items-center gap-3 rounded-xl border border-border/70 bg-background/60 p-3 text-sm"
                >
                    <span
                        class="size-2 shrink-0 rounded-full"
                        :class="reminder.status === 'overdue' ? 'bg-destructive' : 'bg-primary'"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-medium text-foreground">{{ reminder.title }}</span>
                        <span class="mt-0.5 block text-xs text-muted-foreground">{{ reminder.unit_code }} · {{ reminder.due_on }}</span>
                    </span>
                    <span
                        class="shrink-0 rounded-full px-2 py-1 text-[11px] font-medium"
                        :class="reminder.status === 'overdue' ? 'bg-destructive/10 text-destructive' : 'bg-primary/10 text-primary'"
                    >
                        {{ labels.cards[reminder.status] }}
                    </span>
                </li>
            </ul>
        </Card>

        <DashboardCharts
            :title="labels.charts.title"
            :charts="dashboard.charts"
            :labels="labels.charts"
        />

        <Card as="section" class="rounded-2xl border border-border/80 bg-card p-5 shadow-sm sm:p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-foreground">{{ labels.modules }}</h2>
                    <p class="mt-1 text-xs text-muted-foreground">{{ labels.modules_hint }}</p>
                </div>
                <span class="flex size-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <ArrowUpRightIcon class="size-4" aria-hidden="true" />
                </span>
            </div>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="link in moduleLinks"
                    :key="link.href"
                    :href="link.href"
                    class="group flex items-center justify-between gap-3 rounded-xl border border-border/80 bg-background/50 px-3.5 py-3 text-sm font-medium text-foreground transition-all hover:border-primary/30 hover:bg-primary/5"
                >
                    <span class="truncate">{{ link.label }}</span>
                    <ArrowUpRightIcon class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-primary" aria-hidden="true" />
                </Link>
            </div>
        </Card>
    </div>
</template>
