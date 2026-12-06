<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import ApprovalRuleController from '@/actions/App/Http/Controllers/Settings/ApprovalRuleController';
import AmountInput from '@/components/AmountInput.vue';
import InputError from '@/components/InputError.vue';
import ModuleShell from '@/components/ModuleShell.vue';
import Panel from '@/components/Panel.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { companySettingsSections } from '@/lib/companySettings';
import type { Option } from '@/types';

type Tier = { max: string | null; stages: string[] };

const props = defineProps<{
    tiers: (Tier & { from: string })[];
    policies: {
        budget_alert_percent: string;
        accountability_days: string;
        accountability_reminder_days: string;
        overdue_advance_policy: string;
    };
    stages: Option[];
    /** Roles that hold budgets.approve. */
    budgetApproverRoles: string[];
    overduePolicies: Option[];
    lastChanged: { on: string | null; by: string | null } | null;
    history: {
        id: number;
        on: string | null;
        by: string;
        label: string;
        from: string | null;
        to: string | null;
    }[];
}>();

const form = useForm({
    tiers: props.tiers.map((tier): Tier => ({
        max: tier.max,
        stages: [...tier.stages],
    })),
    ...props.policies,
});

const editingSteps = ref<number | null>(null);

const stageLabel = (value: string) =>
    props.stages.find((stage) => stage.value === value)?.label ?? value;

/** Digits grouped for display only, as AmountInput shows them. */
const grouped = (value: string | null) =>
    (value ?? '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');

function toggleStage(tier: Tier, stage: string, on: boolean): void {
    const chosen = new Set(tier.stages);

    if (on) {
        chosen.add(stage);
    } else {
        chosen.delete(stage);
    }

    tier.stages = props.stages
        .map((option) => String(option.value))
        .filter((value) => chosen.has(value));
}

function addTier(): void {
    const last = form.tiers.length - 1;
    const before = form.tiers[last];

    form.tiers.splice(last, 0, { max: '', stages: [...before.stages] });
    editingSteps.value = null;
}

function removeTier(index: number): void {
    form.tiers.splice(index, 1);
    form.tiers[form.tiers.length - 1].max = null;
    editingSteps.value = null;
}

function save(): void {
    form.put(ApprovalRuleController.update.url(), {
        preserveScroll: true,
        onSuccess: () => {
            editingSteps.value = null;
            form.defaults();
        },
    });
}

function discard(): void {
    form.reset();
    form.clearErrors();
    editingSteps.value = null;
}
</script>

<template>
    <Head title="Approval rules & policies" />

    <ModuleShell
        label="Company settings"
        title="Company settings"
        :sections="companySettingsSections('approval-rules')"
    >
        <template #actions>
            <Button
                variant="outline"
                :disabled="!form.isDirty || form.processing"
                @click="discard"
                >Discard</Button
            >
            <Button :disabled="!form.isDirty || form.processing" @click="save"
                >Save changes</Button
            >
        </template>
        <template #intro>
            <template v-if="lastChanged"
                >Last changed {{ lastChanged.on }} by
                {{ lastChanged.by ?? 'the system' }}.
            </template>
            Changes apply to requests submitted after you save.
        </template>

        <Panel title="Financial requests: who approves what">
            <template #aside>
                <button
                    type="button"
                    class="text-status-blue hover:underline"
                    :disabled="form.tiers.length >= 10"
                    @click="addTier"
                >
                    Add tier
                </button>
            </template>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left">
                    <thead>
                        <tr class="caption border-b border-rule">
                            <th class="w-16 px-4 py-2.5 font-normal">Tier</th>
                            <th class="w-40 px-4 py-2.5 font-normal">
                                From (UGX)
                            </th>
                            <th class="w-56 px-4 py-2.5 font-normal">
                                Up to (UGX)
                            </th>
                            <th class="px-4 py-2.5 font-normal">
                                Approval steps, in order
                            </th>
                            <th class="w-40 px-4 py-2.5 text-right font-normal">
                                Edit
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <template
                            v-for="(tier, index) in form.tiers"
                            :key="index"
                        >
                            <tr class="border-b border-rule-2 align-top">
                                <td class="px-4 py-3 font-semibold">
                                    {{ index + 1 }}
                                </td>
                                <td class="px-4 py-3 tabular-nums">
                                    <template v-if="index === 0">0</template>
                                    <template v-else
                                        >Over
                                        {{
                                            grouped(
                                                form.tiers[index - 1].max,
                                            ) || '…'
                                        }}</template
                                    >
                                </td>
                                <td class="px-4 py-2">
                                    <span
                                        v-if="index === form.tiers.length - 1"
                                        class="inline-block py-1 text-ink-2"
                                        >No limit</span
                                    >
                                    <template v-else>
                                        <AmountInput
                                            :id="`tier-${index}-max`"
                                            :model-value="tier.max ?? ''"
                                            :invalid="
                                                !!form.errors[
                                                    `tiers.${index}.max` as keyof typeof form.errors
                                                ]
                                            "
                                            :aria-label="`Tier ${index + 1} upper limit`"
                                            @update:model-value="
                                                tier.max = $event
                                            "
                                        />
                                        <InputError
                                            :message="
                                                form.errors[
                                                    `tiers.${index}.max` as keyof typeof form.errors
                                                ]
                                            "
                                        />
                                    </template>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        v-for="(stage, position) in tier.stages"
                                        :key="stage"
                                        class="whitespace-nowrap"
                                    >
                                        <span
                                            v-if="position > 0"
                                            class="mx-1.5 text-ink-2"
                                            >→</span
                                        >{{ stageLabel(stage) }}
                                    </span>
                                    <span
                                        v-if="tier.stages.length === 0"
                                        class="text-status-red"
                                        >No steps</span
                                    >
                                    <InputError
                                        :message="
                                            form.errors[
                                                `tiers.${index}.stages` as keyof typeof form.errors
                                            ]
                                        "
                                    />
                                </td>
                                <td
                                    class="px-4 py-3 text-right whitespace-nowrap"
                                >
                                    <button
                                        type="button"
                                        class="text-status-blue hover:underline"
                                        :aria-expanded="editingSteps === index"
                                        @click="
                                            editingSteps =
                                                editingSteps === index
                                                    ? null
                                                    : index
                                        "
                                    >
                                        Edit steps
                                    </button>
                                    <button
                                        v-if="form.tiers.length > 1"
                                        type="button"
                                        class="ml-3 text-status-red hover:underline"
                                        @click="removeTier(index)"
                                    >
                                        Remove
                                    </button>
                                </td>
                            </tr>
                            <tr
                                v-if="editingSteps === index"
                                class="border-b border-rule-2 bg-surface-alt"
                            >
                                <td></td>
                                <td colspan="4" class="px-4 py-3">
                                    <fieldset
                                        class="flex flex-wrap items-center gap-5"
                                    >
                                        <legend class="sr-only">
                                            Steps for tier {{ index + 1 }}
                                        </legend>
                                        <label
                                            v-for="stage in stages"
                                            :key="stage.value"
                                            class="flex items-center gap-2"
                                        >
                                            <Checkbox
                                                :model-value="
                                                    tier.stages.includes(
                                                        String(stage.value),
                                                    )
                                                "
                                                @update:model-value="
                                                    toggleStage(
                                                        tier,
                                                        String(stage.value),
                                                        $event === true,
                                                    )
                                                "
                                            />
                                            {{ stage.label }}
                                        </label>
                                        <span class="text-small text-ink-2"
                                            >Steps always run in this
                                            order.</span
                                        >
                                    </fieldset>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <p
                class="border-t border-rule-2 px-4 py-2.5 text-[12.5px] text-ink-2"
            >
                Tiers must run on from each other with no gaps or overlaps.
                Approvers can approve a lower amount; the rest is recorded as
                not approved. If the requester holds a step, that step is
                skipped.
            </p>
        </Panel>

        <div class="grid gap-6 lg:grid-cols-2">
            <Panel title="Separation of duties">
                <dl>
                    <div
                        class="flex items-start justify-between gap-4 border-b border-rule-2 px-4 py-3"
                    >
                        <div>
                            <dt class="font-semibold">
                                People can't approve their own requests
                            </dt>
                            <dd class="text-small text-ink-2">
                                They never see an Approve button on their own
                                request, so another eligible approver has to
                                act. This is always on.
                            </dd>
                        </div>
                        <StatusLabel tone="ink">Locked</StatusLabel>
                    </div>
                    <div
                        class="flex items-start justify-between gap-4 border-b border-rule-2 px-4 py-3"
                    >
                        <div>
                            <dt class="font-semibold">
                                Exceptional self-approval
                            </dt>
                            <dd class="text-small text-ink-2">
                                Let named people approve their own requests up
                                to a set amount, flagged in the audit trail. Not
                                offered: nobody approves their own request (D4).
                            </dd>
                        </div>
                        <StatusLabel tone="gray" hollow>Off</StatusLabel>
                    </div>
                    <div
                        class="flex items-start justify-between gap-4 px-4 py-3"
                    >
                        <div>
                            <dt class="font-semibold">
                                System Administrators approve nothing
                            </dt>
                            <dd class="text-small text-ink-2">
                                Admins manage users and settings but are never
                                business approvers, unless they also hold a
                                business role.
                            </dd>
                        </div>
                        <StatusLabel tone="ink">Locked</StatusLabel>
                    </div>
                </dl>
            </Panel>

            <Panel title="Budgets" padded>
                <div class="flex flex-col gap-5">
                    <div class="grid gap-1.5">
                        <p class="font-semibold text-ink">
                            Original budgets and every revision are approved by
                        </p>
                        <p class="text-ink">
                            Anyone whose role includes
                            <b class="font-semibold">Approve budgets</b> and who
                            can see the project.
                        </p>
                        <div
                            v-if="budgetApproverRoles.length"
                            class="flex flex-wrap items-center gap-1.5"
                        >
                            <span class="text-small text-ink-2"
                                >Roles with it now:</span
                            >
                            <StatusLabel
                                v-for="role in budgetApproverRoles"
                                :key="role"
                                tone="ink"
                                hollow
                                >{{ role }}</StatusLabel
                            >
                        </div>
                        <p v-else class="text-small text-status-red">
                            No role holds Approve budgets, so no budget can be
                            approved.
                        </p>
                        <p class="text-small text-ink-2">
                            Who holds it is set on each role in Users & roles.
                            Nobody approves a budget they proposed. Budgets are
                            never overwritten: each revision keeps its author,
                            reason and approval.
                        </p>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="budget_alert_percent"
                            >Alert when actual + committed reaches</Label
                        >
                        <div class="flex items-center gap-2">
                            <Input
                                id="budget_alert_percent"
                                v-model="form.budget_alert_percent"
                                type="number"
                                min="50"
                                max="100"
                                class="w-24 text-right"
                                :aria-invalid="
                                    !!form.errors.budget_alert_percent ||
                                    undefined
                                "
                            />
                            <span>%</span>
                        </div>
                        <p class="text-small text-ink-2">
                            Applies to each project and each cost category.
                            Alerts go to the PM, Finance and the Director.
                        </p>
                        <InputError
                            :message="form.errors.budget_alert_percent"
                        />
                    </div>
                </div>
            </Panel>
        </div>

        <Panel title="Advances & accountability" padded>
            <div class="grid gap-6 md:grid-cols-2">
                <div class="grid content-start gap-1.5">
                    <Label for="accountability_days">Receipts due within</Label>
                    <div class="flex items-center gap-2">
                        <Input
                            id="accountability_days"
                            v-model="form.accountability_days"
                            type="number"
                            min="1"
                            max="60"
                            class="w-24 text-right"
                            :aria-invalid="
                                !!form.errors.accountability_days || undefined
                            "
                        />
                        <span>days</span>
                    </div>
                    <p class="text-small text-ink-2">
                        Counted from the date of payment.
                    </p>
                    <InputError :message="form.errors.accountability_days" />
                </div>
                <div class="grid content-start gap-1.5">
                    <Label for="accountability_reminder_days"
                        >Reminder before the due date</Label
                    >
                    <div class="flex items-center gap-2">
                        <Input
                            id="accountability_reminder_days"
                            v-model="form.accountability_reminder_days"
                            type="number"
                            min="0"
                            class="w-24 text-right"
                            :aria-invalid="
                                !!form.errors.accountability_reminder_days ||
                                undefined
                            "
                        />
                        <span>days</span>
                    </div>
                    <InputError
                        :message="form.errors.accountability_reminder_days"
                    />
                </div>
                <div class="grid content-start gap-1.5">
                    <Label for="expense-reviewer"
                        >Expense lines are reviewed by</Label
                    >
                    <SearchableSelect
                        id="expense-reviewer"
                        :model-value="'finance'"
                        :options="[
                            { value: 'finance', label: 'Finance Manager' },
                        ]"
                        disabled
                        class="w-64"
                    />
                    <p class="text-small text-ink-2">
                        Submitted lines are never accepted automatically.
                    </p>
                </div>
                <fieldset class="grid content-start gap-2">
                    <legend class="mb-1.5 text-sm font-medium">
                        When someone with an overdue advance asks for more money
                    </legend>
                    <label
                        v-for="policy in overduePolicies"
                        :key="policy.value"
                        class="flex items-center gap-2"
                    >
                        <input
                            v-model="form.overdue_advance_policy"
                            type="radio"
                            name="overdue_advance_policy"
                            :value="policy.value"
                            class="size-4 accent-ink"
                        />
                        {{ policy.label }}
                    </label>
                    <InputError :message="form.errors.overdue_advance_policy" />
                </fieldset>
            </div>
        </Panel>

        <Panel title="Change history">
            <template #aside>Audit trail</template>
            <table v-if="history.length" class="w-full text-left">
                <thead>
                    <tr class="caption border-b border-rule">
                        <th class="w-32 px-4 py-2.5 font-normal">When</th>
                        <th class="w-48 px-4 py-2.5 font-normal">By</th>
                        <th class="px-4 py-2.5 font-normal">Change</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="entry in history"
                        :key="entry.id"
                        class="border-b border-rule-2 last:border-b-0"
                    >
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            {{ entry.on }}
                        </td>
                        <td class="px-4 py-2.5">{{ entry.by }}</td>
                        <td class="px-4 py-2.5">
                            {{ entry.label }}
                            <template v-if="entry.to !== null">
                                <span
                                    v-if="entry.from !== null"
                                    class="ml-1 text-ink-2 line-through"
                                    >{{ entry.from }}</span
                                >
                                → {{ entry.to }}
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-else class="px-4 py-6 text-center text-ink-2">
                No changes recorded yet.
            </p>
        </Panel>
    </ModuleShell>
</template>
