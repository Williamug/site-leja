<script setup lang="ts">
import { computed } from 'vue';
import BudgetController from '@/actions/App/Http/Controllers/Budgets/BudgetController';
import ProjectContractController from '@/actions/App/Http/Controllers/Projects/ProjectContractController';
import ProjectController from '@/actions/App/Http/Controllers/Projects/ProjectController';
import ProjectSiteController from '@/actions/App/Http/Controllers/Projects/ProjectSiteController';
import Money from '@/components/Money.vue';
import PageHeader from '@/components/PageHeader.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { usePermissions } from '@/composables/usePermissions';
import type { ProjectHeaderData, TabItem } from '@/types';

/**
 * The header every project tab shares (design: ProjectDashboard): breadcrumb,
 * name and status, actions, the context strip, and the section tabs.
 *
 * Tabs for modules not built yet are shown in their place, disabled, so the
 * page keeps the shape of the design.
 */
const { project, current } = defineProps<{
    project: ProjectHeaderData;
    current: 'overview' | 'budget' | 'sites' | 'contract';
}>();

const comingWith = (module: string) => `Available with the ${module} module`;

const { can } = usePermissions();

const tabs = computed<TabItem[]>(() => [
    {
        title: 'Overview',
        href: ProjectController.show.url(project.id),
        current: current === 'overview',
    },
    {
        title: 'Budget',
        href: BudgetController.show.url(project.id),
        current: current === 'budget',
        disabled: !project.can.viewBudget,
        hint: project.can.viewBudget
            ? undefined
            : 'Your role cannot see budgets',
    },
    {
        title: 'Requests',
        href: '#',
        disabled: true,
        hint: comingWith('Requests'),
    },
    {
        title: 'Advances',
        href: '#',
        disabled: true,
        hint: comingWith('Advances'),
    },
    {
        title: 'Expenses',
        href: '#',
        disabled: true,
        hint: comingWith('Expenses'),
    },
    {
        title: 'Suppliers',
        href: '#',
        disabled: true,
        hint: comingWith('Payments'),
    },
    ...(can('sites.view')
        ? [
              {
                  title: 'Sites',
                  href: ProjectSiteController.index.url(project.id),
                  current: current === 'sites',
              },
          ]
        : []),
    {
        title: 'Contract',
        href: ProjectContractController.url(project.id),
        current: current === 'contract',
        badge:
            project.guarantees_needing_attention > 0
                ? `${project.guarantees_needing_attention} to renew`
                : undefined,
        hint:
            project.guarantees_needing_attention > 0
                ? 'Guarantees expired or expiring within 30 days'
                : undefined,
    },
    {
        title: 'Documents',
        href: '#',
        disabled: true,
        hint: comingWith('Documents'),
    },
    { title: 'Activity', href: '#', disabled: true, hint: comingWith('Audit') },
]);
</script>

<template>
    <PageHeader
        :title="project.name"
        :breadcrumbs="[
            { title: 'Projects', href: ProjectController.index.url() },
            {
                title: project.reference,
                href: ProjectController.show.url(project.id),
            },
        ]"
        :tabs="tabs"
    >
        <template #status>
            <StatusLabel
                :tone="project.status.tone"
                :hollow="project.status.hollow"
                :struck="project.status.struck"
                >{{ project.status.label }}</StatusLabel
            >
        </template>
        <template v-if="$slots.actions" #actions>
            <slot name="actions" />
        </template>
        <template #meta>
            <dl class="mt-2.5 flex flex-wrap gap-x-7 gap-y-1 text-small">
                <div v-if="project.client_name">
                    <dt class="caption inline">Client</dt>
                    <dd class="ml-1 inline">{{ project.client_name }}</dd>
                </div>
                <div v-if="project.location">
                    <dt class="caption inline">Location</dt>
                    <dd class="ml-1 inline">{{ project.location }}</dd>
                </div>
                <div v-if="project.contract_value">
                    <dt class="caption inline">Contract value</dt>
                    <dd class="ml-1 inline">
                        <Money :value="project.contract_value" />
                    </dd>
                </div>
                <div v-if="project.schedule">
                    <dt class="caption inline">Schedule</dt>
                    <dd class="ml-1 inline">
                        {{ project.schedule
                        }}<span
                            v-if="project.schedule_revised"
                            class="text-ink-2"
                        >
                            (revised)</span
                        >
                    </dd>
                </div>
                <div>
                    <dt class="caption inline">PM</dt>
                    <dd class="ml-1 inline">
                        {{ project.project_manager ?? 'Not yet assigned' }}
                    </dd>
                </div>
            </dl>
        </template>
    </PageHeader>
</template>
