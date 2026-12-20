<script setup lang="ts" generic="T extends object">
import type { TableColumn } from '@/types';

withDefaults(
    defineProps<{
        columns: TableColumn[];
        rows: T[];
        loading?: boolean;
        empty?: string;
        rowKey?: string;
    }>(),
    {
        loading: false,
        empty: 'No records found.',
        rowKey: 'id',
    },
);

function displayValue(value: unknown): string {
    if (value === null || value === undefined) {
        return '';
    }

    if (typeof value === 'object') {
        return '';
    }

    return String(value);
}

function rowKeyValue(row: T, key: string): string | number {
    const value = (row as Record<string, unknown>)[key];

    if (typeof value === 'string' || typeof value === 'number') {
        return value;
    }

    return JSON.stringify(value ?? '');
}
</script>

<template>
    <div class="overflow-x-auto rounded-xl border border-border bg-card">
        <table class="min-w-full divide-y divide-border text-sm">
            <thead class="bg-muted">
                <tr>
                    <th
                        v-for="column in columns"
                        :key="column.key"
                        scope="col"
                        class="px-4 py-3 text-left font-medium text-muted-foreground"
                        :class="column.class"
                    >
                        {{ column.label }}
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                <tr v-if="loading">
                    <td :colspan="columns.length" class="px-4 py-6 text-center text-muted-foreground">Loading…</td>
                </tr>
                <tr v-else-if="rows.length === 0">
                    <td :colspan="columns.length" class="px-4 py-6 text-center text-muted-foreground">{{ empty }}</td>
                </tr>
                <template v-else>
                    <tr v-for="row in rows" :key="rowKeyValue(row, rowKey)" class="hover:bg-accent">
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            class="px-4 py-3 text-foreground"
                            :class="column.class"
                        >
                            <slot :name="`cell-${column.key}`" :row="row" :value="(row as Record<string, unknown>)[column.key]">
                                {{ displayValue((row as Record<string, unknown>)[column.key]) }}
                            </slot>
                        </td>
                    </tr>
                </template>
            </tbody>
            <tfoot v-if="$slots.footer" class="border-t border-border bg-muted/50">
                <slot name="footer" />
            </tfoot>
        </table>
    </div>
</template>
