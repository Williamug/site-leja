<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import BudgetController from '@/actions/App/Http/Controllers/Budgets/BudgetController';
import BudgetRevisionController from '@/actions/App/Http/Controllers/Budgets/BudgetRevisionController';
import ProjectController from '@/actions/App/Http/Controllers/Projects/ProjectController';
import AmountInput from '@/components/AmountInput.vue';
import InputError from '@/components/InputError.vue';
import Money from '@/components/Money.vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
import { Button } from '@/components/ui/button';
import type { MoneyValue, ProjectHeaderData } from '@/types';

type AmountRow = {
    id: number;
    in_force: MoneyValue | null;
    amount: string;
};

const props = defineProps<{
    project: ProjectHeaderData;
    revision: {
        id: number;
        reference: string;
        short_name: string;
        is_original: boolean;
        in_force_name: string | null;
        total: MoneyValue;
        allocated: MoneyValue;
        in_force_total: MoneyValue | null;
    };
    categories: (AmountRow & { code: string; name: string })[];
    sites: (AmountRow & { label: string })[];
}>();

/** Amounts keyed by id, as UpdateBudgetRevisionRequest reads them. */
const amountsById = (rows: AmountRow[]): Record<string, string> =>
    Object.fromEntries(rows.map((row) => [String(row.id), row.amount]));

const form = useForm({
    categories: amountsById(props.categories),
    sites: amountsById(props.sites),
});

const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

function save(): void {
    form.put(
        BudgetRevisionController.update.url({
            project: props.project.id,
            budgetRevision: props.revision.id,
        }),
        { preserveScroll: true },
    );
}

const budgetUrl = computed(() => BudgetController.show.url(props.project.id));
const title = computed(() =>
    props.revision.is_original
        ? 'Original budget'
        : `${props.revision.short_name} draft`,
);
</script>

<template>
    <Head :title="`${revision.reference} · ${project.reference}`" />

    <PageHeader
        :title="title"
        width="form"
        :breadcrumbs="[
            { title: 'Projects', href: ProjectController.index.url() },
            {
                title: project.reference,
                href: ProjectController.show.url(project.id),
            },
            { title: 'Budget', href: budgetUrl },
            { title: revision.reference, href: '#' },
        ]"
    />

    <PageContent width="form">
        <form class="flex flex-col gap-6" @submit.prevent="save">
            <p class="text-ink-2">
                <template v-if="revision.is_original">
                    Enter the budget for each cost category. Leave a category
                    blank if nothing is budgeted for it.
                </template>
                <template v-else>
                    This draft started as a copy of
                    {{ revision.in_force_name }}, the budget in force. Change
                    the amounts that need revising. Nothing changes until a
                    Director approves it.
                </template>
            </p>

            <InputError :message="errors.revision" />

            <Panel title="Budget by cost category">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] border-collapse">
                        <thead>
                            <tr
                                class="font-narrow text-caption tracking-[0.05em] text-ink-2 uppercase"
                            >
                                <th
                                    class="border-b border-ink px-3 py-2 text-left"
                                >
                                    Code
                                </th>
                                <th
                                    class="border-b border-ink px-3 py-2 text-left"
                                >
                                    Category
                                </th>
                                <th
                                    v-if="!revision.is_original"
                                    class="border-b border-ink px-3 py-2 text-right"
                                >
                                    {{ revision.in_force_name }} (in force)
                                </th>
                                <th
                                    class="w-56 border-b border-ink px-3 py-2 text-right"
                                >
                                    {{ revision.short_name }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="category in categories"
                                :key="category.id"
                            >
                                <td
                                    class="border-b border-rule-2 px-3 py-2 align-top"
                                >
                                    {{ category.code }}
                                </td>
                                <td
                                    class="border-b border-rule-2 px-3 py-2 align-top"
                                >
                                    <label :for="`category-${category.id}`">{{
                                        category.name
                                    }}</label>
                                </td>
                                <td
                                    v-if="!revision.is_original"
                                    class="border-b border-rule-2 px-3 py-2 text-right align-top tabular-nums"
                                >
                                    <Money :value="category.in_force" />
                                </td>
                                <td class="border-b border-rule-2 px-3 py-1.5">
                                    <AmountInput
                                        :id="`category-${category.id}`"
                                        v-model="
                                            form.categories[String(category.id)]
                                        "
                                        :invalid="
                                            !!errors[
                                                `categories.${category.id}`
                                            ]
                                        "
                                    />
                                    <InputError
                                        :message="
                                            errors[`categories.${category.id}`]
                                        "
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <InputError :message="errors.categories" class="px-4 py-2" />
            </Panel>

            <Panel v-if="sites.length" title="Allocation to sites">
                <template #aside>Optional</template>
                <p class="px-4 pt-3 text-small text-ink-2">
                    Allocations cannot add up to more than the budget. What is
                    not allocated stays at project level.
                </p>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] border-collapse">
                        <thead>
                            <tr
                                class="font-narrow text-caption tracking-[0.05em] text-ink-2 uppercase"
                            >
                                <th
                                    class="border-b border-ink px-3 py-2 text-left"
                                >
                                    Site
                                </th>
                                <th
                                    v-if="!revision.is_original"
                                    class="border-b border-ink px-3 py-2 text-right"
                                >
                                    {{ revision.in_force_name }} (in force)
                                </th>
                                <th
                                    class="w-56 border-b border-ink px-3 py-2 text-right"
                                >
                                    {{ revision.short_name }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="site in sites" :key="site.id">
                                <td
                                    class="border-b border-rule-2 px-3 py-2 align-top"
                                >
                                    <label :for="`site-${site.id}`">{{
                                        site.label
                                    }}</label>
                                </td>
                                <td
                                    v-if="!revision.is_original"
                                    class="border-b border-rule-2 px-3 py-2 text-right align-top tabular-nums"
                                >
                                    <Money :value="site.in_force" />
                                </td>
                                <td class="border-b border-rule-2 px-3 py-1.5">
                                    <AmountInput
                                        :id="`site-${site.id}`"
                                        v-model="form.sites[String(site.id)]"
                                        :invalid="!!errors[`sites.${site.id}`]"
                                    />
                                    <InputError
                                        :message="errors[`sites.${site.id}`]"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <InputError
                    :message="errors.allocations ?? errors.sites"
                    class="px-4 py-2"
                />
            </Panel>

            <Panel title="Totals as last saved">
                <dl class="px-4 py-1.5">
                    <div
                        v-if="revision.in_force_total"
                        class="flex justify-between gap-3 border-b border-rule-2 py-2.5"
                    >
                        <dt>{{ revision.in_force_name }} (in force)</dt>
                        <dd><Money :value="revision.in_force_total" /></dd>
                    </div>
                    <div
                        class="flex justify-between gap-3 border-b border-rule-2 py-2.5"
                    >
                        <dt>Allocated to sites</dt>
                        <dd><Money :value="revision.allocated" /></dd>
                    </div>
                    <div
                        class="flex justify-between gap-3 border-b-[3px] border-double border-ink py-2.5 font-bold"
                    >
                        <dt>{{ revision.short_name }} total</dt>
                        <dd><Money :value="revision.total" /></dd>
                    </div>
                </dl>
                <p class="px-4 pb-3 text-[12.5px] text-ink-2">
                    Totals are worked out when you save.
                </p>
            </Panel>

            <div class="flex flex-wrap gap-2">
                <Button type="submit" :disabled="form.processing"
                    >Save draft</Button
                >
                <Button variant="outline" as-child>
                    <Link :href="budgetUrl">Back to budget</Link>
                </Button>
            </div>
        </form>
    </PageContent>
</template>
