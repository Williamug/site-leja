<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import CostCategoryController from '@/actions/App/Http/Controllers/Settings/CostCategoryController';
import InputError from '@/components/InputError.vue';
import type { LedgerColumn } from '@/components/LedgerTable.vue';
import LedgerTable from '@/components/LedgerTable.vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
import StatusLabel from '@/components/StatusLabel.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Category = {
    id: number;
    code: string;
    name: string;
    is_system: boolean;
    is_active: boolean;
};

defineProps<{ categories: Category[] }>();

const editing = ref<Category | null>(null);
const editOpen = ref(false);
const editActive = ref(true);

function edit(category: Category): void {
    editing.value = category;
    editActive.value = category.is_active;
    editOpen.value = true;
}

const columns: LedgerColumn[] = [
    { key: 'code', label: 'Code', class: 'w-24' },
    { key: 'name', label: 'Category' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: '', class: 'w-px' },
];
</script>

<template>
    <Head title="Cost categories" />

    <PageHeader
        width="form"
        title="Company settings"
        :tabs="[
            {
                title: 'Cost categories',
                href: CostCategoryController.index.url(),
                current: true,
            },
        ]"
    >
        One list for budgets, requests and expenses, so every figure adds up
        along the same lines.
    </PageHeader>

    <PageContent width="form">
        <Panel title="Add a category" padded>
            <Form
                v-bind="CostCategoryController.store.form()"
                reset-on-success
                class="flex flex-wrap items-start gap-3"
                v-slot="{ errors, processing }"
            >
                <div class="grid w-28 gap-1.5">
                    <Label for="code">Code</Label>
                    <Input
                        id="code"
                        name="code"
                        placeholder="MAT"
                        class="uppercase"
                        required
                    />
                    <InputError :message="errors.code" />
                </div>
                <div class="grid min-w-60 flex-1 gap-1.5">
                    <Label for="name">Name</Label>
                    <Input id="name" name="name" required />
                    <InputError :message="errors.name" />
                </div>
                <Button type="submit" class="mt-6" :disabled="processing"
                    >Add category</Button
                >
            </Form>
        </Panel>

        <Panel title="Categories">
            <template #aside
                >Switched-off categories stay on past records</template
            >
            <LedgerTable
                :columns="columns"
                :rows="categories"
                :row-key="(row) => row.id"
            >
                <template #cell-code="{ row }">
                    <span class="font-narrow font-semibold">{{
                        row.code
                    }}</span>
                </template>
                <template #cell-status="{ row }">
                    <StatusLabel v-if="row.is_system" tone="gray"
                        >System · posted automatically</StatusLabel
                    >
                    <StatusLabel v-else-if="row.is_active" tone="green"
                        >In use</StatusLabel
                    >
                    <StatusLabel v-else tone="gray" hollow
                        >Switched off</StatusLabel
                    >
                </template>
                <template #cell-actions="{ row }">
                    <Button
                        v-if="!row.is_system"
                        variant="link"
                        size="sm"
                        @click="edit(row)"
                        >Edit</Button
                    >
                </template>
            </LedgerTable>
        </Panel>
    </PageContent>

    <Dialog v-model:open="editOpen">
        <DialogContent v-if="editing" class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Edit {{ editing.name }}</DialogTitle>
            </DialogHeader>
            <Form
                v-bind="CostCategoryController.update.form(editing.id)"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
                @success="editOpen = false"
            >
                <div class="grid gap-1.5">
                    <Label for="edit_code">Code</Label>
                    <Input
                        id="edit_code"
                        name="code"
                        class="uppercase"
                        :default-value="editing.code"
                        required
                    />
                    <InputError :message="errors.code" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="edit_name">Name</Label>
                    <Input
                        id="edit_name"
                        name="name"
                        :default-value="editing.name"
                        required
                    />
                    <InputError :message="errors.name" />
                </div>
                <label class="flex items-center gap-2">
                    <input type="hidden" name="is_active" value="0" />
                    <input
                        v-model="editActive"
                        type="checkbox"
                        name="is_active"
                        value="1"
                        class="size-4 accent-ink"
                    />
                    In use: people can choose it on new budgets, requests and
                    expenses
                </label>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="editOpen = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="processing"
                        >Save category</Button
                    >
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
