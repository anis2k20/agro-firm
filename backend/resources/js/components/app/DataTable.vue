<script setup lang="ts" generic="T extends object">
import type { TableColumn } from '@/types';
import Card from '@/components/ui/card/Card.vue';
import Table from '@/components/ui/table/Table.vue';
import TableBody from '@/components/ui/table/TableBody.vue';
import TableCell from '@/components/ui/table/TableCell.vue';
import TableFooter from '@/components/ui/table/TableFooter.vue';
import TableHead from '@/components/ui/table/TableHead.vue';
import TableHeader from '@/components/ui/table/TableHeader.vue';
import TableRow from '@/components/ui/table/TableRow.vue';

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
    <Card class="overflow-hidden rounded-xl border border-border bg-card p-0 shadow-sm ring-0">
        <div class="overflow-x-auto">
            <Table class="min-w-full divide-y divide-border text-sm">
                <TableHeader class="bg-muted">
                    <TableRow>
                    <TableHead
                        v-for="column in columns"
                        :key="column.key"
                        scope="col"
                        class="px-4 py-3 text-left font-medium text-muted-foreground"
                        :class="column.class"
                    >
                        {{ column.label }}
                    </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody class="divide-y divide-border">
                    <TableRow v-if="loading">
                        <TableCell :colspan="columns.length" class="px-4 py-6 text-center text-muted-foreground">
                            Loading…
                        </TableCell>
                    </TableRow>
                    <TableRow v-else-if="rows.length === 0">
                        <TableCell :colspan="columns.length" class="px-4 py-6 text-center text-muted-foreground">
                            {{ empty }}
                        </TableCell>
                    </TableRow>
                    <template v-else>
                        <TableRow v-for="row in rows" :key="rowKeyValue(row, rowKey)" class="hover:bg-accent">
                            <TableCell
                            v-for="column in columns"
                            :key="column.key"
                            class="px-4 py-3 text-foreground"
                            :class="column.class"
                        >
                            <slot :name="`cell-${column.key}`" :row="row" :value="(row as Record<string, unknown>)[column.key]">
                                {{ displayValue((row as Record<string, unknown>)[column.key]) }}
                            </slot>
                            </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
                <TableFooter v-if="$slots.footer" class="border-t border-border bg-muted/50">
                    <slot name="footer" />
                </TableFooter>
            </Table>
        </div>
    </Card>
</template>
