<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AuditTrailController from '@/actions/App/Http/Controllers/Audit/AuditTrailController';
import FilterBar from '@/components/FilterBar.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Pagination from '@/components/Pagination.vue';
import Panel from '@/components/Panel.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types';

type Option = { value: string | number; label: string };

type Row = {
    id: number;
    when: string;
    user: string;
    role: string | null;
    action: string;
    type: string;
    record: string | null;
    change: string;
};

type Detail = Row & {
    when_full: string;
    from: string;
    ip: string | null;
    reason: string | null;
    changes: { field: string; before: string; after: string }[];
};

type Filters = {
    from: string | null;
    to: string | null;
    user: number | null;
    action: string | null;
    module: string | null;
    project: number | null;
    search: string | null;
};

const props = defineProps<{
    entries: Paginated<Row>;
    entry: Detail | null;
    filters: Filters;
    options: {
        users: Option[];
        actions: Option[];
        modules: Option[];
        projects: Option[];
    };
    readOnly: boolean;
}>();

const from = ref(props.filters.from ?? '');
const to = ref(props.filters.to ?? '');
const user = ref<string | number | null>(props.filters.user);
const action = ref<string | number | null>(props.filters.action);
const module = ref<string | number | null>(props.filters.module);
const project = ref<string | number | null>(props.filters.project);
const search = ref(props.filters.search ?? '');

const query = computed(() => ({
    from: from.value || undefined,
    to: to.value || undefined,
    user: user.value || undefined,
    action: action.value || undefined,
    module: module.value || undefined,
    project: project.value || undefined,
    search: search.value || undefined,
}));

const hasFilters = computed(() =>
    Object.values(props.filters).some(
        (value) => value !== null && value !== '',
    ),
);

function applyFilters(): void {
    router.get(AuditTrailController.index.url(), query.value, {
        preserveState: true,
        replace: true,
    });
}

function resetFilters(): void {
    from.value = '';
    to.value = '';
    user.value = null;
    action.value = null;
    module.value = null;
    project.value = null;
    search.value = '';
    router.get(AuditTrailController.index.url(), {}, { replace: true });
}

function open(row: Row): void {
    router.get(
        AuditTrailController.index.url(),
        { ...query.value, page: props.entries.current_page, entry: row.id },
        { preserveState: true, preserveScroll: true, only: ['entry'] },
    );
}

function close(): void {
    router.get(
        AuditTrailController.index.url(),
        { ...query.value, page: props.entries.current_page },
        { preserveState: true, preserveScroll: true, only: ['entry'] },
    );
}

const exportUrl = computed(() =>
    AuditTrailController.export.url({ query: query.value }),
);

const columns: LedgerColumn[] = [
    { key: 'when', label: 'When', class: 'whitespace-nowrap' },
    { key: 'user', label: 'User' },
    { key: 'action', label: 'Action' },
    { key: 'record', label: 'Record' },
    { key: 'change', label: 'Change' },
];

const summary = computed(() => {
    const { total, from: first, to: last } = props.entries;

    if (total === 0) {
        return 'No entries match these filters.';
    }

    return `Showing ${first}–${last} of ${total} ${total === 1 ? 'entry' : 'entries'}, newest first.`;
});
</script>

<template>
    <Head title="Audit trail" />

    <div
        v-if="readOnly"
        class="border-b border-rule bg-status-blue-bg px-4 py-2 text-small text-status-blue md:px-6"
    >
        You have read-only access. You can view and export records but can't
        change them.
    </div>

    <PageHeader title="Audit trail">
        Every significant action, who did it and what changed. Entries can't be
        edited or deleted.
        <template #actions>
            <Button variant="outline" as-child>
                <a :href="exportUrl">Export CSV</a>
            </Button>
        </template>
    </PageHeader>

    <FilterBar>
        <form
            class="flex flex-wrap items-center gap-3"
            @submit.prevent="applyFilters"
        >
            <label class="caption flex items-center gap-2">
                From
                <Input
                    v-model="from"
                    type="date"
                    class="h-10 w-40 font-sans tracking-normal normal-case"
                    @change="applyFilters"
                />
            </label>
            <label class="caption flex items-center gap-2">
                To
                <Input
                    v-model="to"
                    type="date"
                    class="h-10 w-40 font-sans tracking-normal normal-case"
                    @change="applyFilters"
                />
            </label>
            <label class="caption flex items-center gap-2">
                User
                <SearchableSelect
                    v-model="user"
                    :options="options.users"
                    placeholder="All users"
                    search-placeholder="Search users…"
                    class="w-44 font-sans tracking-normal normal-case"
                    @update:model-value="applyFilters"
                />
            </label>
            <label class="caption flex items-center gap-2">
                Action
                <SearchableSelect
                    v-model="action"
                    :options="options.actions"
                    placeholder="All actions"
                    search-placeholder="Search actions…"
                    class="w-44 font-sans tracking-normal normal-case"
                    @update:model-value="applyFilters"
                />
            </label>
            <label class="caption flex items-center gap-2">
                Record type
                <SearchableSelect
                    v-model="module"
                    :options="options.modules"
                    placeholder="All record types"
                    search-placeholder="Search record types…"
                    class="w-48 font-sans tracking-normal normal-case"
                    @update:model-value="applyFilters"
                />
            </label>
            <label class="caption flex items-center gap-2">
                Project
                <SearchableSelect
                    v-model="project"
                    :options="options.projects"
                    placeholder="All projects"
                    search-placeholder="Search projects…"
                    class="w-48 font-sans tracking-normal normal-case"
                    @update:model-value="applyFilters"
                />
            </label>
            <Input
                v-model="search"
                type="search"
                placeholder="Search by reference"
                aria-label="Search by reference or words in the change"
                title="A reference such as PRJ-0012, or words in the change. Press Enter to search."
                class="h-10 w-48"
            />
            <Button
                type="button"
                variant="ghost"
                size="sm"
                :disabled="!hasFilters"
                @click="resetFilters"
                >Reset</Button
            >
        </form>
    </FilterBar>

    <PageContent>
        <div class="flex flex-col gap-6 xl:flex-row xl:items-start">
            <Panel title="Entries" class="min-w-0 flex-1">
                <LedgerTable
                    :columns="columns"
                    :rows="entries.data"
                    :row-key="(row) => row.id"
                    min-width="52rem"
                    empty-text="No entries match these filters."
                >
                    <template #cell-when="{ row }">
                        <button
                            type="button"
                            class="text-left whitespace-nowrap text-status-blue hover:underline"
                            :aria-pressed="entry?.id === row.id"
                            @click="open(row)"
                        >
                            {{ row.when }}
                        </button>
                    </template>
                    <template #cell-user="{ row }">
                        <div class="font-semibold">{{ row.user }}</div>
                        <div v-if="row.role" class="text-small text-ink-2">
                            {{ row.role }}
                        </div>
                    </template>
                    <template #cell-action="{ row }">
                        <span class="whitespace-nowrap">{{ row.action }}</span>
                        <div class="text-small text-ink-2">{{ row.type }}</div>
                    </template>
                    <template #cell-record="{ row }">
                        <span v-if="row.record" class="font-mono text-small">{{
                            row.record
                        }}</span>
                        <span v-else class="text-ink-2">—</span>
                    </template>
                    <template #cell-change="{ row }">
                        <span
                            class="cursor-pointer"
                            :class="{ 'font-semibold': entry?.id === row.id }"
                            @click="open(row)"
                            >{{ row.change }}</span
                        >
                    </template>
                </LedgerTable>
                <p
                    class="border-t border-rule-2 px-4 py-2.5 text-small text-ink-2"
                >
                    {{ summary }} Choose a time to see the entry in full.
                </p>
                <Pagination :page="entries" />
            </Panel>

            <Panel
                v-if="entry"
                title="Entry detail"
                class="w-full shrink-0 xl:sticky xl:top-4 xl:w-[26rem]"
            >
                <template #aside>
                    <Button variant="link" size="sm" @click="close"
                        >Close</Button
                    >
                </template>
                <dl
                    class="grid grid-cols-[6.5rem_1fr] gap-x-3 gap-y-2 px-4 py-3"
                >
                    <dt class="text-ink-2">Action</dt>
                    <dd class="font-semibold">
                        {{ entry.action }} · {{ entry.type }}
                    </dd>
                    <template v-if="entry.record">
                        <dt class="text-ink-2">Record</dt>
                        <dd class="font-mono text-small">{{ entry.record }}</dd>
                    </template>
                    <dt class="text-ink-2">By</dt>
                    <dd>
                        {{ entry.user
                        }}<template v-if="entry.role"
                            >, {{ entry.role }}</template
                        >
                    </dd>
                    <dt class="text-ink-2">When</dt>
                    <dd>{{ entry.when_full }}</dd>
                    <dt class="text-ink-2">From</dt>
                    <dd>
                        {{ entry.from
                        }}<span
                            v-if="entry.ip"
                            class="block text-small text-ink-2"
                            >IP {{ entry.ip }}</span
                        >
                    </dd>
                </dl>
                <p class="border-t border-rule-2 px-4 py-3">
                    {{ entry.change }}
                </p>
                <table
                    v-if="entry.changes.length"
                    class="w-full border-collapse border-t border-rule-2"
                >
                    <thead>
                        <tr>
                            <th
                                v-for="heading in ['Field', 'Before', 'After']"
                                :key="heading"
                                class="border-b border-ink px-4 py-2 text-left font-narrow text-[12px] font-semibold tracking-[.05em] text-ink-2 uppercase"
                            >
                                {{ heading }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="change in entry.changes" :key="change.field">
                            <td
                                class="border-b border-rule-2 px-4 py-2 align-top text-ink-2"
                            >
                                {{ change.field }}
                            </td>
                            <td
                                class="border-b border-rule-2 px-4 py-2 align-top break-words"
                            >
                                {{ change.before }}
                            </td>
                            <td
                                class="border-b border-rule-2 px-4 py-2 align-top break-words"
                            >
                                {{ change.after }}
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div
                    v-if="entry.reason"
                    class="border-t border-rule-2 px-4 py-3"
                >
                    <div class="caption text-ink-2">Reason</div>
                    <p>{{ entry.reason }}</p>
                </div>
                <p
                    class="border-t border-rule-2 px-4 py-2.5 text-small text-ink-2"
                >
                    Records are never edited in place. A correction adds a new
                    entry, and the original stays.
                </p>
            </Panel>
        </div>
    </PageContent>
</template>
