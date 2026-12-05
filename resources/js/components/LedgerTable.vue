<script setup lang="ts" generic="Row extends Record<string, unknown>">
import type { StatusTone } from '@/types';

export type LedgerColumn = {
    key: string;
    label: string;
    numeric?: boolean;
    class?: string;
};

/**
 * The default way to show money (Foundations · Ledger table): narrow caps
 * headers over a 1px ink rule, plain ruled rows, right-aligned figures, a
 * bold total with a double rule. Only exceptions get a tinted row. Wide
 * tables scroll inside their panel with the first column kept in view.
 *
 * Cells render `row[key]` unless a `#cell-{key}` slot is given.
 */
const {
    columns,
    rows,
    rowKey,
    total = null,
    rowTone = () => null,
    minWidth,
    emptyText = 'Nothing to show yet.',
} = defineProps<{
    columns: LedgerColumn[];
    rows: Row[];
    rowKey: (row: Row) => string | number;
    total?: Record<string, unknown> | null;
    rowTone?: (row: Row) => Extract<StatusTone, 'red' | 'amber'> | null;
    minWidth?: string;
    emptyText?: string;
}>();

/** Background for a row's cells: tinted for exceptions, white otherwise. */
function cellBackground(row: Row): string {
    const tone = rowTone(row);

    if (tone === 'red') {
        return 'bg-status-red-bg';
    }

    if (tone === 'amber') {
        return 'bg-status-amber-bg';
    }

    return 'bg-surface group-hover:bg-surface-hover';
}
</script>

<template>
    <div class="overflow-x-auto">
        <table
            class="w-full border-collapse"
            :style="minWidth ? { minWidth } : undefined"
        >
            <thead>
                <tr>
                    <th
                        v-for="(column, index) in columns"
                        :key="column.key"
                        scope="col"
                        class="border-b border-ink bg-surface px-3 py-2 font-narrow text-caption tracking-[0.05em] whitespace-nowrap text-ink-2 uppercase"
                        :class="[
                            column.numeric ? 'text-right' : 'text-left',
                            { 'sticky left-0 z-10': index === 0 },
                            column.class,
                        ]"
                    >
                        {{ column.label }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="rows.length === 0">
                    <td
                        :colspan="columns.length"
                        class="px-3 py-6 text-center text-small text-ink-2"
                    >
                        {{ emptyText }}
                    </td>
                </tr>
                <tr v-for="row in rows" :key="rowKey(row)" class="group">
                    <td
                        v-for="(column, index) in columns"
                        :key="column.key"
                        class="border-b border-rule-2 px-3 py-[9px] align-top"
                        :class="[
                            cellBackground(row),
                            column.numeric
                                ? 'text-right whitespace-nowrap tabular-nums'
                                : '',
                            { 'sticky left-0': index === 0 },
                            column.class,
                        ]"
                    >
                        <slot
                            :name="`cell-${column.key}`"
                            :row="row"
                            :value="row[column.key]"
                            >{{ row[column.key] }}</slot
                        >
                    </td>
                </tr>
            </tbody>
            <tfoot v-if="total">
                <tr class="bg-surface font-bold">
                    <td
                        v-for="column in columns"
                        :key="column.key"
                        class="border-t border-b-[3px] [border-bottom-style:double] border-t-ink border-b-ink px-3 py-[9px]"
                        :class="
                            column.numeric
                                ? 'text-right whitespace-nowrap tabular-nums'
                                : ''
                        "
                    >
                        <slot
                            :name="`total-${column.key}`"
                            :value="total[column.key]"
                            >{{ total[column.key] }}</slot
                        >
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</template>
