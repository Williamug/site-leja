<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import ProjectController from '@/actions/App/Http/Controllers/Projects/ProjectController';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import Money from '@/components/Money.vue';
import PageContent from '@/components/PageContent.vue';
import Panel from '@/components/Panel.vue';
import type { EditableGuarantee } from '@/components/projects/GuaranteeDialog.vue';
import GuaranteeDialog from '@/components/projects/GuaranteeDialog.vue';
import ProjectHeader from '@/components/projects/ProjectHeader.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import type {
    MoneyValue,
    Option,
    ProjectHeaderData,
    StatusValue,
} from '@/types';

type GuaranteeRow = EditableGuarantee & {
    type_label: string;
    amount: MoneyValue;
    expires_on_display: string;
    standing: { label: string; tone: StatusValue['tone'] };
};

defineProps<{
    project: ProjectHeaderData;
    details: {
        description: string | null;
        contract_number: string | null;
        consultant: string | null;
        contract_type: string | null;
        start_date: string | null;
        expected_completion_date: string | null;
        revised_completion_date: string | null;
        actual_completion_date: string | null;
        includes_vat: boolean;
        retention_percent: string | null;
        defects_liability_months: number | null;
        defects_liability_ends_on: string | null;
        advance_payment: MoneyValue | null;
        advance_recovery_percent: string | null;
        created_by: string;
        created_at: string | null;
    };
    guarantees: GuaranteeRow[];
    guaranteeTypes: Option[];
}>();

const guaranteeDialogOpen = ref(false);
const editingGuarantee = ref<GuaranteeRow | null>(null);

function openGuaranteeDialog(guarantee: GuaranteeRow | null): void {
    editingGuarantee.value = guarantee;
    guaranteeDialogOpen.value = true;
}

/** Percentages arrive as "10.00"; show "10%". */
function percent(value: string | null): string {
    return value === null ? '—' : `${Number(value)}%`;
}

const guaranteeColumns: LedgerColumn[] = [
    { key: 'type_label', label: 'Guarantee' },
    { key: 'reference', label: 'Reference' },
    { key: 'issuer', label: 'Bank or insurer' },
    { key: 'amount', label: 'Amount', numeric: true },
    { key: 'expires_on_display', label: 'Expires' },
    { key: 'standing', label: 'Status' },
    { key: 'actions', label: '', class: 'w-px' },
];
</script>

<template>
    <Head :title="`Contract · ${project.reference}`" />

    <ProjectHeader :project="project" current="contract">
        <template v-if="project.can.edit" #actions>
            <Button variant="outline" as-child>
                <Link :href="ProjectController.edit.url(project.id)"
                    >Edit project</Link
                >
            </Button>
        </template>
    </ProjectHeader>

    <PageContent>
        <div class="flex flex-wrap items-start gap-6">
            <Panel title="Contract" padded class="min-w-0 flex-[999_1_640px]">
                <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="caption">Contract number</dt>
                        <dd class="mt-1">
                            {{ details.contract_number ?? '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="caption">Contract type</dt>
                        <dd class="mt-1">{{ details.contract_type ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="caption">Consultant</dt>
                        <dd class="mt-1">{{ details.consultant ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="caption">VAT</dt>
                        <dd class="mt-1">
                            {{
                                details.includes_vat
                                    ? 'Contract value includes VAT'
                                    : 'Contract value excludes VAT'
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt class="caption">Retention</dt>
                        <dd class="mt-1">
                            {{ percent(details.retention_percent) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="caption">Defects liability</dt>
                        <dd class="mt-1">
                            <template v-if="details.defects_liability_months"
                                >{{
                                    details.defects_liability_months
                                }}
                                months</template
                            >
                            <template v-else>—</template>
                            <span
                                v-if="details.defects_liability_ends_on"
                                class="block text-small text-ink-2"
                                >Ends
                                {{ details.defects_liability_ends_on }}</span
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="caption">Advance payment</dt>
                        <dd class="mt-1">
                            <Money
                                v-if="details.advance_payment"
                                :value="details.advance_payment"
                            />
                            <template v-else>—</template>
                        </dd>
                    </div>
                    <div>
                        <dt class="caption">Advance recovery</dt>
                        <dd class="mt-1">
                            {{ percent(details.advance_recovery_percent) }}
                            <span
                                v-if="details.advance_recovery_percent"
                                class="text-small text-ink-2"
                                >per certificate</span
                            >
                        </dd>
                    </div>
                </dl>
                <p
                    v-if="details.description"
                    class="mt-4 border-t border-rule-2 pt-4 text-ink-2"
                >
                    {{ details.description }}
                </p>
            </Panel>

            <Panel title="Dates" class="min-w-0 flex-[1_1_320px]">
                <dl class="px-4 py-1.5">
                    <div
                        class="flex justify-between gap-3 border-b border-rule-2 py-2.5"
                    >
                        <dt>Start</dt>
                        <dd class="tabular-nums">
                            {{ details.start_date ?? '—' }}
                        </dd>
                    </div>
                    <div
                        class="flex justify-between gap-3 border-b border-rule-2 py-2.5"
                    >
                        <dt>Contract completion</dt>
                        <dd class="tabular-nums">
                            <s
                                v-if="details.revised_completion_date"
                                class="text-ink-2"
                                >{{ details.expected_completion_date }}</s
                            >
                            <template v-else>{{
                                details.expected_completion_date ?? '—'
                            }}</template>
                        </dd>
                    </div>
                    <div
                        class="flex justify-between gap-3 border-b border-rule-2 py-2.5"
                    >
                        <dt>Revised completion</dt>
                        <dd class="tabular-nums">
                            {{ details.revised_completion_date ?? '—' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt>Handed over</dt>
                        <dd class="tabular-nums">
                            {{ details.actual_completion_date ?? '—' }}
                        </dd>
                    </div>
                </dl>
                <p class="px-4 pb-3 text-[12.5px] text-ink-2">
                    Created by {{ details.created_by }} on
                    {{ details.created_at }}
                </p>
            </Panel>
        </div>

        <Panel title="Guarantees and bonds">
            <template #aside>
                <span class="flex items-center gap-3">
                    <span class="hidden sm:inline"
                        >Flagged 30 days before expiry</span
                    >
                    <Button
                        v-if="project.can.edit"
                        variant="outline"
                        size="sm"
                        @click="openGuaranteeDialog(null)"
                        >Record guarantee</Button
                    >
                </span>
            </template>
            <LedgerTable
                :columns="guaranteeColumns"
                :rows="guarantees"
                :row-key="(row) => row.id"
                :row-tone="
                    (row) =>
                        row.standing.tone === 'red'
                            ? 'red'
                            : row.standing.tone === 'amber'
                              ? 'amber'
                              : null
                "
                min-width="820px"
                empty-text="No guarantees recorded. Record performance bonds and advance payment guarantees to be warned before they expire."
            >
                <template #cell-reference="{ row }">
                    {{ row.reference ?? '—' }}
                </template>
                <template #cell-issuer="{ row }">
                    {{ row.issuer ?? '—' }}
                </template>
                <template #cell-amount="{ row }">
                    <Money :value="row.amount" />
                </template>
                <template #cell-standing="{ row }">
                    <StatusLabel :tone="row.standing.tone">{{
                        row.standing.label
                    }}</StatusLabel>
                </template>
                <template #cell-actions="{ row }">
                    <Button
                        v-if="project.can.edit"
                        variant="link"
                        size="sm"
                        @click="openGuaranteeDialog(row)"
                        >Edit</Button
                    >
                </template>
            </LedgerTable>
        </Panel>
    </PageContent>

    <GuaranteeDialog
        v-if="project.can.edit"
        v-model:open="guaranteeDialogOpen"
        :project-id="project.id"
        :guarantee="editingGuarantee"
        :types="guaranteeTypes"
    />
</template>
