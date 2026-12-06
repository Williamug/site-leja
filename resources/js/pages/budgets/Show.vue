<script setup lang="ts">
import { Form, Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BudgetController from '@/actions/App/Http/Controllers/Budgets/BudgetController';
import BudgetRevisionController from '@/actions/App/Http/Controllers/Budgets/BudgetRevisionController';
import ComingSoonButton from '@/components/ComingSoonButton.vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import Money from '@/components/Money.vue';
import PageContent from '@/components/PageContent.vue';
import Panel from '@/components/Panel.vue';
import ProjectHeader from '@/components/projects/ProjectHeader.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import type { StatementFigure } from '@/components/StatementStrip.vue';
import StatementStrip from '@/components/StatementStrip.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type {
    BudgetCategoryRow,
    BudgetHistoryRow,
    MoneyValue,
    PendingRevision,
    ProjectHeaderData,
    SiteAllocationRow,
} from '@/types';

type Totals = Record<string, MoneyValue | string | null>;

const props = defineProps<{
    project: ProjectHeaderData;
    summary: {
        original: MoneyValue | null;
        original_note: string | null;
        revised: MoneyValue | null;
        revised_label: string;
        actual: MoneyValue | null;
        committed: MoneyValue | null;
        remaining: MoneyValue | null;
    };
    revisionOptions: { value: number; label: string }[];
    selected: {
        id: number;
        short_name: string;
        is_in_force: boolean;
        is_original: boolean;
    } | null;
    categories: {
        rows: BudgetCategoryRow[];
        total: Totals | null;
        pending_label: string | null;
    };
    history: BudgetHistoryRow[];
    pending: PendingRevision | null;
    sites: { rows: SiteAllocationRow[]; total: Totals | null };
    can: { propose: boolean };
}>();

const showing = ref<string | number | null>(props.selected?.id ?? null);

function showRevision(value: string | number | null): void {
    router.get(
        BudgetController.show.url(props.project.id),
        { revision: value ?? undefined },
        { preserveScroll: true, replace: true },
    );
}

const hasApprovedBudget = computed(() => props.summary.revised !== null);

const figures = computed<StatementFigure[]>(() => [
    {
        label: '1 · Original budget',
        value: props.summary.original,
        note: props.summary.original_note ?? undefined,
    },
    {
        label: `2 · ${props.summary.revised_label}`,
        value: props.summary.revised,
    },
    { label: '3 · Actual expenditure', value: props.summary.actual },
    { label: '4 · Committed', value: props.summary.committed },
    { label: '5 · Remaining = 2 − 3 − 4', value: props.summary.remaining },
]);

const categoryColumns = computed<LedgerColumn[]>(() => {
    const selected = props.selected;
    const columns: LedgerColumn[] = [
        { key: 'code', label: 'Code' },
        { key: 'name', label: 'Category' },
        { key: 'original', label: 'Original', numeric: true },
    ];

    if (selected && !selected.is_original && hasApprovedBudget.value) {
        columns.push({
            key: 'change',
            label: `${selected.short_name} change`,
            numeric: true,
        });
    }

    columns.push(
        {
            key: 'budget',
            label: selected?.is_in_force
                ? 'Revised budget'
                : `${selected?.short_name} budget`,
            numeric: true,
        },
        { key: 'actual', label: 'Actual', numeric: true },
        { key: 'committed', label: 'Committed', numeric: true },
        { key: 'remaining', label: 'Remaining', numeric: true },
        { key: 'used', label: 'Used', numeric: true },
    );

    if (props.categories.pending_label) {
        columns.push({
            key: 'pending',
            label: props.categories.pending_label,
            numeric: true,
            class: 'bg-surface-hover italic',
        });
    }

    return columns;
});

const notTracked = ['actual', 'committed', 'remaining', 'used'];

const historyColumns: LedgerColumn[] = [
    { key: 'reference', label: 'Revision' },
    { key: 'change', label: 'Change', numeric: true },
    { key: 'total', label: 'Budget after', numeric: true },
    { key: 'reason', label: 'Reason' },
    { key: 'proposed_by', label: 'Proposed' },
    { key: 'status', label: 'Decision' },
];

const siteColumns: LedgerColumn[] = [
    { key: 'label', label: 'Site' },
    { key: 'allocated', label: 'Allocated', numeric: true },
    { key: 'actual', label: 'Actual', numeric: true },
    { key: 'committed', label: 'Committed', numeric: true },
    { key: 'remaining', label: 'Remaining', numeric: true },
    { key: 'used', label: 'Used', numeric: true },
];

const pendingIsDraft = computed(() => props.pending?.status.value === 'draft');

/** Where "Change allocation" and "Continue draft" go: the open draft. */
const draftEditUrl = computed(() =>
    props.pending && pendingIsDraft.value && props.pending.can.edit
        ? BudgetRevisionController.edit.url({
              project: props.project.id,
              budgetRevision: props.pending.id,
          })
        : null,
);

/**
 * Who can decide the revision in progress, as "Grace Namuli or Peter
 * Okello". The names come from the server; null when nobody can.
 */
const approvers = computed(() => {
    const names = props.pending?.approvers ?? [];

    return names.length === 0
        ? null
        : new Intl.ListFormat('en', { type: 'disjunction' }).format(names);
});

const nobodyCanApprove =
    'Nobody else can approve it yet: give someone the Approve budgets permission for this project.';

/** The approver's decision: one comment, approve or reject. */
const decision = useForm({ comment: '' });

/** Errors the service raises against the revision itself. */
const decisionErrors = computed(
    () => decision.errors as Record<string, string | undefined>,
);

function decide(verb: 'approve' | 'reject'): void {
    if (!props.pending) {
        return;
    }

    const route =
        verb === 'approve'
            ? BudgetRevisionController.approve
            : BudgetRevisionController.reject;

    decision.submit(
        route({ project: props.project.id, budgetRevision: props.pending.id }),
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head :title="`Budget · ${project.reference}`" />

    <ProjectHeader :project="project" current="budget">
        <template #actions>
            <template v-if="revisionOptions.length > 1">
                <Label for="showing" class="caption">Showing</Label>
                <SearchableSelect
                    id="showing"
                    v-model="showing"
                    :options="revisionOptions"
                    search-placeholder="Search revisions…"
                    aria-label="Revision shown"
                    class="w-64"
                    @update:model-value="showRevision"
                />
            </template>
            <ComingSoonButton module="Reports"
                >Budget variance report</ComingSoonButton
            >
            <Button v-if="draftEditUrl" as-child>
                <Link :href="draftEditUrl"
                    >Continue {{ pending?.short_name }} draft</Link
                >
            </Button>
            <Form
                v-else-if="can.propose"
                v-bind="BudgetRevisionController.store.form(project.id)"
                #default="{ processing }"
            >
                <Button type="submit" :disabled="processing">{{
                    hasApprovedBudget || history.length
                        ? 'Revise budget'
                        : 'Propose original budget'
                }}</Button>
            </Form>
        </template>
    </ProjectHeader>

    <PageContent>
        <Panel statement aria-label="Budget totals">
            <StatementStrip v-if="hasApprovedBudget" :figures="figures" />
            <EmptyState v-else-if="pending">
                No approved budget yet. {{ pending.reference }} proposes the
                original budget and is waiting for approval.
            </EmptyState>
            <EmptyState v-else>
                No budget yet. The Project Manager proposes the original budget
                by cost category, and someone who can approve budgets approves
                it.
            </EmptyState>
        </Panel>

        <Panel v-if="selected" title="Budget by cost category">
            <template v-if="categories.pending_label" #aside>
                The italic column shows {{ pending?.reference }}. It has no
                effect until it is approved.
            </template>
            <LedgerTable
                :columns="categoryColumns"
                :rows="categories.rows"
                :row-key="(row) => row.id"
                :total="categories.total"
                min-width="1100px"
                empty-text="This revision budgets nothing yet."
            >
                <template
                    v-for="key in ['original', 'change', 'budget', 'pending']"
                    :key="key"
                    #[`cell-${key}`]="{ value }"
                >
                    <Money
                        :value="value as MoneyValue | null"
                        :strong="key === 'budget'"
                    />
                </template>
                <template v-for="key in notTracked" :key="key" #[`cell-${key}`]>
                    <span class="text-ink-2">—</span>
                </template>
                <template #total-name>Total</template>
                <template
                    v-for="key in ['original', 'change', 'budget', 'pending']"
                    :key="key"
                    #[`total-${key}`]="{ value }"
                >
                    <Money :value="value as MoneyValue | null" />
                </template>
                <template v-for="key in notTracked" :key="key" #[`total-${key}`]
                    >—</template
                >
            </LedgerTable>
            <p
                class="border-t border-rule-2 px-4 py-2.5 text-[12.5px] text-ink-2"
            >
                Used = (actual + committed) ÷ revised budget. Actual and
                committed appear here once requests, advances and the expense
                register are recorded.
            </p>
        </Panel>

        <div v-if="history.length" class="flex flex-wrap items-start gap-6">
            <Panel title="Revision history" class="min-w-0 flex-[999_1_640px]">
                <template #aside>
                    Revisions are never overwritten. Each one keeps its author,
                    reason and approval.
                </template>
                <LedgerTable
                    :columns="historyColumns"
                    :rows="history"
                    :row-key="(row) => row.id"
                    min-width="760px"
                >
                    <template #cell-reference="{ row }">
                        <span class="font-semibold">{{ row.reference }}</span>
                    </template>
                    <template #cell-change="{ row }">
                        <Money :value="row.change" />
                    </template>
                    <template #cell-total="{ row }">
                        <Money :value="row.total" />
                    </template>
                    <template #cell-reason="{ row }">
                        {{ row.reason ?? '—' }}
                    </template>
                    <template #cell-proposed_by="{ row }">
                        {{ row.proposed_by }}
                        <span
                            v-if="row.proposed_on"
                            class="block text-[12.5px] text-ink-2"
                            >{{ row.proposed_on }}</span
                        >
                    </template>
                    <template #cell-status="{ row }">
                        <StatusLabel
                            :tone="row.status.tone"
                            :hollow="row.status.hollow"
                            >{{ row.status.label }}</StatusLabel
                        >
                        <span
                            v-if="row.decided_by"
                            class="block text-[12.5px] text-ink-2"
                            >{{ row.decided_by }} · {{ row.decided_on }}</span
                        >
                        <span
                            v-if="row.decision_comment"
                            class="mt-0.5 block text-[12.5px] text-ink-2"
                            >“{{ row.decision_comment }}”</span
                        >
                    </template>
                </LedgerTable>
            </Panel>

            <Panel
                v-if="pending"
                statement
                :title="`${pending.short_name} ${pendingIsDraft ? 'draft' : 'submitted'}`"
                class="min-w-0 flex-[1_1_380px]"
            >
                <template #aside>
                    <StatusLabel
                        :tone="pending.status.tone"
                        :hollow="pending.status.hollow"
                        >{{ pending.status.label }}</StatusLabel
                    >
                </template>
                <div class="flex flex-col gap-3 px-4 py-3.5">
                    <dl>
                        <div
                            v-for="change in pending.changes"
                            :key="change.label"
                            class="flex justify-between gap-3 border-b border-rule-2 py-2"
                        >
                            <dt>{{ change.label }}</dt>
                            <dd class="text-right tabular-nums">
                                <template v-if="!pending.is_original"
                                    ><Money :value="change.from" />
                                    →
                                </template>
                                <Money :value="change.to" />
                            </dd>
                        </div>
                        <div
                            class="flex justify-between gap-3 border-b-[3px] border-double border-ink py-2 font-bold"
                        >
                            <dt>
                                {{
                                    pending.is_original ? 'Total' : 'Net change'
                                }}
                            </dt>
                            <dd class="text-right">
                                <Money
                                    :value="
                                        pending.is_original
                                            ? pending.total
                                            : pending.net_change
                                    "
                                />
                            </dd>
                        </div>
                    </dl>
                    <p
                        v-if="pending.changes.length === 0"
                        class="text-small text-ink-2"
                    >
                        No category amounts changed yet.
                    </p>
                    <p
                        v-if="pending.allocations_changed"
                        class="text-small text-ink-2"
                    >
                        Site allocations change too.
                    </p>

                    <!-- Draft: the proposer writes the reason and submits. -->
                    <Form
                        v-if="pendingIsDraft && pending.can.edit"
                        v-bind="
                            BudgetRevisionController.submit.form({
                                project: project.id,
                                budgetRevision: pending.id,
                            })
                        "
                        class="flex flex-col gap-3"
                        #default="{ errors, processing }"
                    >
                        <div class="flex flex-col gap-1.5">
                            <Label for="reason" class="font-semibold"
                                >Reason
                                <span class="font-normal text-ink-2">{{
                                    pending.is_original
                                        ? '— optional'
                                        : '— required'
                                }}</span></Label
                            >
                            <textarea
                                id="reason"
                                name="reason"
                                rows="3"
                                class="w-full rounded border border-field bg-surface px-2.5 py-2 text-body text-ink outline-none"
                                :placeholder="
                                    pending.is_original
                                        ? 'e.g. Original budget from tender BOQ'
                                        : 'What changed, and why'
                                "
                                :value="pending.reason ?? ''"
                            />
                            <InputError :message="errors.reason" />
                            <InputError :message="errors.revision" />
                        </div>
                        <p class="text-small text-ink-2">
                            <template v-if="approvers"
                                >Approval needed:
                                <b class="font-semibold text-ink">{{
                                    approvers
                                }}</b
                                >. Nobody approves a budget they
                                proposed.</template
                            >
                            <template v-else>{{ nobodyCanApprove }}</template>
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <Button type="submit" :disabled="processing"
                                >Submit for approval</Button
                            >
                            <Button
                                v-if="draftEditUrl"
                                variant="outline"
                                as-child
                            >
                                <Link :href="draftEditUrl">Edit lines</Link>
                            </Button>
                        </div>
                    </Form>
                    <p v-else-if="pendingIsDraft" class="text-small text-ink-2">
                        Being prepared by {{ pending.proposed_by }}.
                    </p>

                    <!-- Submitted: the reason, then the approver's decision. -->
                    <template v-else>
                        <p class="text-small">
                            {{ pending.reason ?? 'No reason given.' }}
                        </p>
                        <p class="text-small text-ink-2">
                            Submitted by {{ pending.proposed_by }} on
                            {{ pending.submitted_on }}.
                        </p>
                        <form
                            v-if="pending.can.decide"
                            class="flex flex-col gap-3"
                            @submit.prevent="decide('approve')"
                        >
                            <div class="flex flex-col gap-1.5">
                                <Label for="comment" class="font-semibold"
                                    >Comment
                                    <span class="font-normal text-ink-2"
                                        >— required to reject</span
                                    ></Label
                                >
                                <textarea
                                    id="comment"
                                    v-model="decision.comment"
                                    rows="3"
                                    class="w-full rounded border border-field bg-surface px-2.5 py-2 text-body text-ink outline-none"
                                />
                                <InputError
                                    :message="decision.errors.comment"
                                />
                                <InputError
                                    :message="
                                        decisionErrors.decision ??
                                        decisionErrors.revision
                                    "
                                />
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    type="submit"
                                    variant="success"
                                    :disabled="decision.processing"
                                    >Approve {{ pending.short_name }}</Button
                                >
                                <Button
                                    type="button"
                                    variant="destructive"
                                    :disabled="decision.processing"
                                    @click="decide('reject')"
                                    >Reject</Button
                                >
                            </div>
                        </form>
                        <p v-else class="text-small text-ink-2">
                            {{
                                approvers
                                    ? `Waiting for a decision from ${approvers}.`
                                    : nobodyCanApprove
                            }}
                        </p>
                    </template>
                </div>
            </Panel>
        </div>

        <Panel v-if="selected" title="Allocation to sites">
            <template v-if="draftEditUrl" #aside>
                <Button variant="outline" size="sm" as-child>
                    <Link :href="draftEditUrl">Change allocation</Link>
                </Button>
            </template>
            <LedgerTable
                :columns="siteColumns"
                :rows="sites.rows"
                :row-key="(row) => row.key"
                :total="sites.total"
                min-width="700px"
            >
                <template #cell-label="{ row }">
                    <span :class="{ 'text-ink-2': row.muted }">{{
                        row.label
                    }}</span>
                </template>
                <template #cell-allocated="{ row }">
                    <span :class="{ 'text-ink-2': row.muted }"
                        ><Money :value="row.allocated"
                    /></span>
                </template>
                <template v-for="key in notTracked" :key="key" #[`cell-${key}`]>
                    <span class="text-ink-2">—</span>
                </template>
                <template #total-label>Total</template>
                <template #total-allocated="{ value }">
                    <Money :value="value as MoneyValue" />
                </template>
                <template v-for="key in notTracked" :key="key" #[`total-${key}`]
                    >—</template
                >
            </LedgerTable>
        </Panel>
    </PageContent>
</template>
