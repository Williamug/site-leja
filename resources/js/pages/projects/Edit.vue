<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ProjectController from '@/actions/App/Http/Controllers/Projects/ProjectController';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
import ProjectForm from '@/components/projects/ProjectForm.vue';
import type { Option, Person, ProjectFormValues } from '@/types';

defineProps<{
    project: ProjectFormValues & { id: number; reference: string };
    people: Person[];
    statuses: Option[];
    contractTypes: Option[];
}>();
</script>

<template>
    <Head :title="`Edit ${project.reference}`" />

    <PageHeader
        width="form"
        :title="`Edit ${project.reference}`"
        :breadcrumbs="[
            { title: 'Projects', href: ProjectController.index.url() },
            {
                title: project.reference,
                href: ProjectController.show.url(project.id),
            },
            { title: 'Edit', href: ProjectController.edit.url(project.id) },
        ]"
    />

    <PageContent width="form">
        <Panel padded>
            <ProjectForm
                :values="project"
                :people="people"
                :statuses="statuses"
                :contract-types="contractTypes"
                :action="ProjectController.update.form(project.id)"
                :cancel-href="ProjectController.show.url(project.id)"
                submit-label="Save changes"
            />
        </Panel>
    </PageContent>
</template>
