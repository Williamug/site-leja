<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import ProjectSiteController from '@/actions/App/Http/Controllers/Projects/ProjectSiteController';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Option, Person } from '@/types';

export type EditableSite = {
    id: number;
    reference: string;
    code: string | null;
    name: string;
    location: string | null;
    site_manager_id: number | null;
    status: { value: string };
};

/**
 * Adds a site to a project, or edits one (when `site` is given).
 */
const {
    projectId,
    site = null,
    people,
    statuses,
} = defineProps<{
    projectId: number;
    site?: EditableSite | null;
    people: Person[];
    statuses: Option[];
}>();

const open = defineModel<boolean>('open', { default: false });

const siteManagerId = ref<number | null>(null);
const status = ref('active');

watch(open, (isOpen) => {
    if (isOpen) {
        siteManagerId.value = site?.site_manager_id ?? null;
        status.value = site?.status.value ?? 'active';
    }
});

const managerOptions = people.map((person) => ({
    value: person.id,
    label: person.role ? `${person.name} · ${person.role}` : person.name,
}));
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{
                    site ? `Edit site ${site.reference}` : 'Add site'
                }}</DialogTitle>
                <DialogDescription v-if="!site">
                    The site reference is given when it is saved.
                </DialogDescription>
            </DialogHeader>
            <Form
                v-bind="
                    site
                        ? ProjectSiteController.update.form({
                              project: projectId,
                              site: site.id,
                          })
                        : ProjectSiteController.store.form(projectId)
                "
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <div class="grid gap-1.5">
                    <Label for="site_code">Short code</Label>
                    <Input
                        id="site_code"
                        name="code"
                        class="w-32 uppercase"
                        placeholder="B1"
                        :default-value="site?.code ?? ''"
                        required
                    />
                    <p class="text-[12.5px] text-ink-2">
                        What people call it on site. Shown as "B1 · Main block".
                    </p>
                    <InputError :message="errors.code" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="site_name">Site name</Label>
                    <Input
                        id="site_name"
                        name="name"
                        :default-value="site?.name ?? ''"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="site_location">Location</Label>
                    <Input
                        id="site_location"
                        name="location"
                        :default-value="site?.location ?? ''"
                    />
                    <InputError :message="errors.location" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="site_manager_id">Site manager</Label>
                    <SearchableSelect
                        id="site_manager_id"
                        name="site_manager_id"
                        v-model="siteManagerId"
                        :options="managerOptions"
                        placeholder="Not yet assigned"
                        search-placeholder="Search people…"
                    />
                    <InputError :message="errors.site_manager_id" />
                </div>
                <div v-if="site" class="grid gap-1.5">
                    <Label for="site_status">Status</Label>
                    <SearchableSelect
                        id="site_status"
                        name="status"
                        v-model="status"
                        :options="statuses"
                    />
                    <InputError :message="errors.status" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="processing">{{
                        site ? 'Save site' : 'Add site'
                    }}</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
