<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import ProjectAssignmentController from '@/actions/App/Http/Controllers/Projects/ProjectAssignmentController';
import InputError from '@/components/InputError.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import type { Person } from '@/types';

const { projectId, people, sites } = defineProps<{
    projectId: number;
    people: Person[];
    sites: { id: number; code: string | null; name: string }[];
}>();

const open = defineModel<boolean>('open', { default: false });

const userId = ref<number | null>(null);
const siteId = ref<number | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        userId.value = null;
        siteId.value = null;
    }
});

const personOptions = people.map((person) => ({
    value: person.id,
    label: person.role ? `${person.name} · ${person.role}` : person.name,
}));
const siteOptions = sites.map((site) => ({
    value: site.id,
    label: site.code ? `${site.code} · ${site.name}` : site.name,
}));
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Assign a person</DialogTitle>
                <DialogDescription>
                    They will see this project, or only the chosen site. What
                    they can do on it still depends on their role.
                </DialogDescription>
            </DialogHeader>
            <Form
                v-bind="ProjectAssignmentController.store.form(projectId)"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <div class="grid gap-1.5">
                    <Label for="assign_user_id">Person</Label>
                    <SearchableSelect
                        id="assign_user_id"
                        name="user_id"
                        v-model="userId"
                        :options="personOptions"
                        placeholder="Choose a person"
                        search-placeholder="Search people…"
                        :invalid="!!errors.user_id"
                    />
                    <InputError :message="errors.user_id" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="assign_site_id">Access to</Label>
                    <SearchableSelect
                        id="assign_site_id"
                        name="site_id"
                        v-model="siteId"
                        :options="siteOptions"
                        placeholder="Whole project"
                        search-placeholder="Search sites…"
                    />
                    <InputError :message="errors.site_id" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="processing">Assign</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
