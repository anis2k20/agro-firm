<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import FlashBanner from '@/components/app/FlashBanner.vue';
import { colorPalettes, useTheme, type ColorPalette, type ThemeMode } from '@/composables/useTheme';
import type { AppPageProps } from '@/types';

interface NavItem {
    label: { en: string; bn: string };
    href: string;
    permission?: string;
}

interface NavGroup {
    label?: { en: string; bn: string };
    items: NavItem[];
}

const page = usePage<AppPageProps>();
const { mode, palette, setPalette, setTheme } = useTheme();

const sidebarOpen = ref(false);
const paletteMenu = ref<HTMLDetailsElement | null>(null);

const permissions = computed(() => new Set(page.props.auth.permissions ?? []));
const user = computed(() => page.props.auth.user);
const appName = computed(() => page.props.appName || 'Agro Farm');
const isBn = computed(() => page.props.locale === 'bn');

const copy = computed(() => ({
    menu: isBn.value ? 'মেনু' : 'Menu',
    openMenu: isBn.value ? 'মেনু খুলুন' : 'Open menu',
    closeMenu: isBn.value ? 'মেনু বন্ধ করুন' : 'Close menu',
    language: isBn.value ? 'ভাষা' : 'Language',
    theme: isBn.value ? 'থিম' : 'Theme',
    palette: isBn.value ? 'রঙের প্যালেট' : 'Color palette',
    logout: isBn.value ? 'লগ আউট' : 'Log out',
    errorsSummary: isBn.value ? 'হাইলাইট করা ঘরগুলো ঠিক করুন।' : 'Please fix the highlighted fields.',
    light: isBn.value ? 'লাইট' : 'Light',
    dark: isBn.value ? 'ডার্ক' : 'Dark',
    system: isBn.value ? 'সিস্টেম' : 'System',
}));

const groups: NavGroup[] = [
    {
        items: [{ label: { en: 'Dashboard', bn: 'ড্যাশবোর্ড' }, href: '/dashboard' }],
    },
    {
        label: { en: 'Master data', bn: 'মৌলিক তথ্য' },
        items: [
            { label: { en: 'Species', bn: 'প্রজাতি' }, href: '/species', permission: 'species.view' },
            { label: { en: 'Breeds', bn: 'জাত' }, href: '/breeds', permission: 'breeds.view' },
            { label: { en: 'Sheds', bn: 'শেড' }, href: '/sheds', permission: 'sheds.view' },
            { label: { en: 'Ponds', bn: 'পুকুর' }, href: '/ponds', permission: 'ponds.view' },
            { label: { en: 'Suppliers', bn: 'সরবরাহকারী' }, href: '/suppliers', permission: 'suppliers.view' },
            { label: { en: 'Items', bn: 'মালামাল' }, href: '/items', permission: 'items.view' },
            { label: { en: 'Products', bn: 'পণ্য' }, href: '/products', permission: 'products.view' },
        ],
    },
    {
        label: { en: 'Livestock', bn: 'প্রাণিসম্পদ' },
        items: [
            {
                label: { en: 'Livestock units', bn: 'প্রাণিসম্পদ একক' },
                href: '/livestock-units',
                permission: 'livestock_units.view',
            },
        ],
    },
    {
        label: { en: 'Daily entry', bn: 'দৈনিক এন্ট্রি' },
        items: [
            { label: { en: 'Feedings', bn: 'খাদ্য প্রদান' }, href: '/feedings', permission: 'feedings.view' },
            { label: { en: 'Treatments', bn: 'চিকিৎসা' }, href: '/treatments', permission: 'treatments.view' },
            {
                label: { en: 'Vaccine schedules', bn: 'টিকা সময়সূচি' },
                href: '/vaccine-schedules',
                permission: 'treatments.view',
            },
            { label: { en: 'Expenses', bn: 'খরচ' }, href: '/expenses', permission: 'expenses.view' },
            { label: { en: 'Production', bn: 'উৎপাদন' }, href: '/productions', permission: 'productions.view' },
            { label: { en: 'Water logs', bn: 'পানির লগ' }, href: '/water-logs', permission: 'water_logs.view' },
        ],
    },
    {
        label: { en: 'Stock', bn: 'স্টক' },
        items: [
            { label: { en: 'Stock overview', bn: 'স্টক ওভারভিউ' }, href: '/stock', permission: 'stock.view' },
            { label: { en: 'Purchases', bn: 'ক্রয়' }, href: '/purchases', permission: 'purchases.view' },
        ],
    },
    {
        label: { en: 'Sales & customers', bn: 'বিক্রয় ও ক্রেতা' },
        items: [
            { label: { en: 'Customers', bn: 'ক্রেতা' }, href: '/customers', permission: 'customers.view' },
            { label: { en: 'Sales', bn: 'বিক্রয়' }, href: '/sales', permission: 'sales.view' },
            { label: { en: 'Vouchers', bn: 'ভাউচার' }, href: '/vouchers', permission: 'vouchers.view' },
        ],
    },
    {
        label: { en: 'Reports', bn: 'রিপোর্ট' },
        items: [
            { label: { en: 'Unit report', bn: 'একক রিপোর্ট' }, href: '/reports/units', permission: 'reports.profit' },
            { label: { en: 'Sector report', bn: 'খাত রিপোর্ট' }, href: '/reports/sectors', permission: 'reports.profit' },
            { label: { en: 'Farm report', bn: 'খামার রিপোর্ট' }, href: '/reports/farm', permission: 'reports.profit' },
            { label: { en: 'FCR', bn: 'এফসিআর' }, href: '/reports/fcr', permission: 'reports.profit' },
            { label: { en: 'Dues', bn: 'বকেয়া' }, href: '/reports/dues', permission: 'reports.profit' },
            { label: { en: 'Sales report', bn: 'বিক্রয় রিপোর্ট' }, href: '/reports/sales', permission: 'reports.profit' },
            {
                label: { en: 'Feed & medicine usage', bn: 'খাদ্য ও ওষুধ ব্যবহার' },
                href: '/reports/usage',
                permission: 'reports.operational',
            },
            {
                label: { en: 'Mortality', bn: 'মৃত্যুহার' },
                href: '/reports/mortality',
                permission: 'reports.operational',
            },
            {
                label: { en: 'Stock report', bn: 'স্টক রিপোর্ট' },
                href: '/reports/stock',
                permission: 'reports.operational',
            },
        ],
    },
    {
        items: [{ label: { en: 'Users', bn: 'ব্যবহারকারী' }, href: '/users', permission: 'users.view' }],
    },
    {
        items: [{ label: { en: 'Settings', bn: 'সেটিংস' }, href: '/settings', permission: 'settings.view' }],
    },
    {
        items: [
            {
                label: { en: 'Activity log', bn: 'কার্যকলাপ লগ' },
                href: '/activity-log',
                permission: 'activity_log.view',
            },
        ],
    },
];

const visibleGroups = computed<NavGroup[]>(() =>
    groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => !item.permission || permissions.value.has(item.permission)),
        }))
        .filter((group) => group.items.length > 0),
);

const roleLabel = computed(() => {
    const role = user.value?.role;

    if (!role) {
        return '';
    }

    const roles: Record<string, { en: string; bn: string }> = {
        owner: { en: 'Owner', bn: 'মালিক' },
        manager: { en: 'Manager', bn: 'ম্যানেজার' },
        cashier: { en: 'Cashier', bn: 'ক্যাশিয়ার' },
        worker: { en: 'Worker', bn: 'কর্মী' },
    };

    return roles[role] ? label(roles[role]) : role;
});

const themeOptions: { value: ThemeMode; label: 'light' | 'dark' | 'system' }[] = [
    { value: 'light', label: 'light' },
    { value: 'dark', label: 'dark' },
    { value: 'system', label: 'system' },
];

function label(value: { en: string; bn: string } | undefined): string {
    if (!value) {
        return '';
    }

    return isBn.value ? value.bn : value.en;
}

function isActive(href: string): boolean {
    const path = page.url.split('?')[0] ?? page.url;

    return path === href || path.startsWith(`${href}/`);
}

function closeSidebar(): void {
    sidebarOpen.value = false;
}

function closePaletteMenu(): void {
    if (paletteMenu.value) {
        paletteMenu.value.open = false;
    }
}

function closePaletteMenuOnOutsideClick(event: PointerEvent): void {
    const target = event.target;

    if (!(target instanceof Node) || !paletteMenu.value?.contains(target)) {
        closePaletteMenu();
    }
}

function closePaletteMenuOnEscape(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        closePaletteMenu();
    }
}

function selectPalette(value: ColorPalette): void {
    setPalette(value);
    closePaletteMenu();
}

onMounted(() => {
    document.addEventListener('pointerdown', closePaletteMenuOnOutsideClick);
    document.addEventListener('keydown', closePaletteMenuOnEscape);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', closePaletteMenuOnOutsideClick);
    document.removeEventListener('keydown', closePaletteMenuOnEscape);
});

function switchLocale(locale: 'en' | 'bn'): void {
    router.post('/locale', { locale }, { preserveScroll: true });
}

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen bg-background text-foreground">
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-30 bg-overlay lg:hidden"
            aria-hidden="true"
            @click="closeSidebar"
        />

        <aside
            id="admin-sidebar"
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-sidebar-border bg-sidebar text-sidebar-foreground transition-transform duration-200 lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            :aria-label="copy.menu"
        >
            <div class="flex h-16 items-center gap-2 border-b border-sidebar-border px-4">
                <img src="/favicon.ico" alt="" width="28" height="28" class="h-7 w-7" />
                <span class="truncate text-sm font-semibold">{{ appName }}</span>
                <button
                    type="button"
                    class="ml-auto rounded-md p-1.5 text-sidebar-foreground hover:bg-sidebar-accent lg:hidden"
                    :aria-label="copy.closeMenu"
                    @click="closeSidebar"
                >
                    ✕
                </button>
            </div>

            <nav class="admin-sidebar-nav flex-1 space-y-4 overflow-y-auto px-2 py-4">
                <div v-for="(group, index) in visibleGroups" :key="index">
                    <p
                        v-if="group.label"
                        class="px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-muted-foreground"
                    >
                        {{ label(group.label) }}
                    </p>
                    <Link
                        v-for="item in group.items"
                        :key="item.href"
                        :href="item.href"
                        class="block rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                        :class="
                            isActive(item.href)
                                ? 'bg-sidebar-primary text-sidebar-primary-foreground'
                                : 'text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground'
                        "
                        @click="closeSidebar"
                    >
                        {{ label(item.label) }}
                    </Link>
                </div>
            </nav>

            <div class="border-t border-sidebar-border p-3">
                <div class="mb-2 px-1">
                    <p class="truncate text-sm font-semibold">{{ user?.name }}</p>
                    <p class="truncate text-xs text-muted-foreground">{{ roleLabel }}</p>
                </div>
                <button
                    type="button"
                    class="w-full rounded-lg border border-sidebar-border px-3 py-1.5 text-sm font-medium hover:bg-sidebar-accent"
                    @click="logout"
                >
                    {{ copy.logout }}
                </button>
            </div>
        </aside>

        <div class="lg:pl-64">
            <header
                class="sticky top-0 z-20 flex h-auto min-h-16 flex-wrap items-center gap-3 border-b border-border bg-background/95 px-4 py-2 backdrop-blur"
            >
                <button
                    type="button"
                    class="rounded-md p-1.5 text-foreground hover:bg-accent lg:hidden"
                    :aria-label="copy.openMenu"
                    aria-controls="admin-sidebar"
                    :aria-expanded="sidebarOpen ? 'true' : 'false'"
                    @click="sidebarOpen = true"
                >
                    ☰
                </button>

                <div class="ml-auto flex flex-wrap items-center justify-end gap-3">
                    <div
                        class="flex items-center gap-1 rounded-lg border border-border bg-muted p-0.5"
                        role="group"
                        :aria-label="copy.language"
                    >
                        <button
                            type="button"
                            class="rounded-md px-2 py-1 text-xs font-semibold"
                            :class="
                                page.props.locale === 'en'
                                    ? 'bg-card text-foreground shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="switchLocale('en')"
                        >
                            EN
                        </button>
                        <button
                            type="button"
                            class="rounded-md px-2 py-1 text-xs font-semibold"
                            :class="
                                page.props.locale === 'bn'
                                    ? 'bg-card text-foreground shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="switchLocale('bn')"
                        >
                            বাংলা
                        </button>
                    </div>

                    <div
                        class="flex items-center gap-1 rounded-lg border border-border bg-muted p-0.5"
                        role="group"
                        :aria-label="copy.theme"
                    >
                        <button
                            v-for="option in themeOptions"
                            :key="option.value"
                            type="button"
                            class="rounded-md px-2 py-1 text-xs font-medium"
                            :class="
                                mode === option.value
                                    ? 'bg-card text-foreground shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="setTheme(option.value)"
                        >
                            {{ copy[option.label] }}
                        </button>
                    </div>

                    <details ref="paletteMenu" class="relative">
                        <summary
                            class="flex cursor-pointer list-none items-center gap-2 rounded-lg border border-border bg-card px-2 py-1.5 text-xs font-medium text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            :aria-label="copy.palette"
                        >
                            {{ isBn ? 'রং' : 'Color' }}
                            <span
                                class="h-4 w-4 rounded-full border border-border"
                                :style="{
                                    backgroundColor:
                                        colorPalettes.find((option) => option.value === palette)?.swatch,
                                }"
                                aria-hidden="true"
                            />
                        </summary>
                        <div
                            class="absolute right-0 z-50 mt-2 grid min-w-40 gap-1 rounded-lg border border-border bg-card p-2 shadow-lg"
                            role="group"
                            :aria-label="copy.palette"
                        >
                            <button
                                v-for="option in colorPalettes"
                                :key="option.value"
                                type="button"
                                class="flex items-center gap-2 rounded-md px-2 py-1.5 text-left text-xs font-medium text-foreground hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                :aria-pressed="palette === option.value"
                                :aria-label="label(option.label)"
                                @click="selectPalette(option.value)"
                            >
                                <span
                                    class="h-4 w-4 shrink-0 rounded-full border border-border"
                                    :style="{ backgroundColor: option.swatch }"
                                    aria-hidden="true"
                                />
                                {{ label(option.label) }}
                            </button>
                        </div>
                    </details>

                    <span class="hidden text-sm text-muted-foreground sm:inline">{{ user?.name }}</span>
                    <button
                        type="button"
                        class="rounded-lg border border-border px-3 py-1.5 text-sm font-medium hover:bg-accent"
                        @click="logout"
                    >
                        {{ copy.logout }}
                    </button>
                </div>
            </header>

            <main class="mx-auto w-full px-5 py-6">
                <FlashBanner :errors-summary="copy.errorsSummary" />
                <slot />
            </main>
        </div>
    </div>
</template>
