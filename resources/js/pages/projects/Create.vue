<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ProjectController from '@/actions/App/Http/Controllers/Projects/ProjectController';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
import ProjectForm from '@/components/projects/ProjectForm.vue';
import type { Option, Person } from '@/types';

defineProps<{ people: Person[]; statuses: Option[] }>();
</script>

<template>
    <Head title="New project" />

    <PageHeader
        width="form"
        title="New project"
        :breadcrumbs="[
            { title: 'Projects', href: ProjectController.index.url() },
            { title: 'New project', href: ProjectController.create.url() },
        ]"
    >
        The reference is given when the project is saved. Sites and the budget
        are added from the project page.
    </PageHeader>

    <PageContent width="form">
        <Panel padded>
            <ProjectForm
                :values="{
                    name: '',
                    client_name: null,
                    description: null,
                    location: null,
                    contract_value: '',
                    start_date: null,
                    expected_completion_date: null,
                    project_manager_id: null,
                    status: 'draft',
                }"
                :people="people"
                :statuses="statuses"
                :action="ProjectController.store.form()"
                :cancel-href="ProjectController.index.url()"
                submit-label="Create project"
            />
        </Panel>
    </PageContent>
</template>
