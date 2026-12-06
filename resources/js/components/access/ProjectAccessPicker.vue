<script setup lang="ts">
/**
 * The projects and sites a person is given: a whole project, or chosen
 * sites of it. Submits as `assignments[i][project_id]` and
 * `assignments[i][site_id]` hidden inputs, so it drops into an Inertia <Form>.
 */
export type Assignment = { project_id: number; site_id: number | null };
export type AccessProject = {
    id: number;
    name: string;
    sites: { id: number; name: string }[];
};

const { projects } = defineProps<{ projects: AccessProject[] }>();
const model = defineModel<Assignment[]>({ required: true });

function wholeProject(projectId: number): boolean {
    return model.value.some(
        (row) => row.project_id === projectId && row.site_id === null,
    );
}

function hasSite(projectId: number, siteId: number): boolean {
    return model.value.some(
        (row) => row.project_id === projectId && row.site_id === siteId,
    );
}

function toggleProject(projectId: number, on: boolean): void {
    const others = model.value.filter((row) => row.project_id !== projectId);
    model.value = on
        ? [...others, { project_id: projectId, site_id: null }]
        : others;
}

function toggleSite(projectId: number, siteId: number, on: boolean): void {
    const others = model.value.filter(
        (row) => !(row.project_id === projectId && row.site_id === siteId),
    );
    model.value = on
        ? [...others, { project_id: projectId, site_id: siteId }]
        : others;
}
</script>

<template>
    <div
        class="max-h-64 overflow-y-auto rounded border border-field bg-surface"
    >
        <p v-if="projects.length === 0" class="p-3 text-small text-ink-2">
            No projects yet.
        </p>
        <div
            v-for="project in projects"
            :key="project.id"
            class="border-b border-rule px-3 py-2 last:border-b-0"
        >
            <label class="flex items-center gap-2 font-semibold">
                <input
                    type="checkbox"
                    class="size-4 accent-ink"
                    :checked="wholeProject(project.id)"
                    @change="
                        toggleProject(
                            project.id,
                            ($event.target as HTMLInputElement).checked,
                        )
                    "
                />
                {{ project.name }}
                <span
                    v-if="wholeProject(project.id)"
                    class="font-normal text-ink-2"
                    >· all sites</span
                >
            </label>
            <div
                v-if="!wholeProject(project.id) && project.sites.length"
                class="mt-1 flex flex-wrap gap-x-4 gap-y-1 pl-6"
            >
                <label
                    v-for="site in project.sites"
                    :key="site.id"
                    class="flex items-center gap-2 text-small"
                >
                    <input
                        type="checkbox"
                        class="size-4 accent-ink"
                        :checked="hasSite(project.id, site.id)"
                        @change="
                            toggleSite(
                                project.id,
                                site.id,
                                ($event.target as HTMLInputElement).checked,
                            )
                        "
                    />
                    {{ site.name }}
                </label>
            </div>
        </div>
    </div>
    <template
        v-for="(row, index) in model"
        :key="`${row.project_id}-${row.site_id}`"
    >
        <input
            type="hidden"
            :name="`assignments[${index}][project_id]`"
            :value="row.project_id"
        />
        <input
            v-if="row.site_id !== null"
            type="hidden"
            :name="`assignments[${index}][site_id]`"
            :value="row.site_id"
        />
    </template>
</template>
