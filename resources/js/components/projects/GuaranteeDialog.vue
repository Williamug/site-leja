<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import ProjectGuaranteeController from '@/actions/App/Http/Controllers/Projects/ProjectGuaranteeController';
import AmountInput from '@/components/AmountInput.vue';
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
import type { Option } from '@/types';

export type EditableGuarantee = {
    id: number;
    type: string;
    reference: string | null;
    issuer: string | null;
    amount_input: string;
    issued_on: string | null;
    expires_on: string;
    released_on: string | null;
};

/**
 * Records a guarantee or bond, or edits one: an extension is a new expiry
 * date, and returning it to the bank is a release date.
 */
const {
    projectId,
    guarantee = null,
    types,
} = defineProps<{
    projectId: number;
    guarantee?: EditableGuarantee | null;
    types: Option[];
}>();

const open = defineModel<boolean>('open', { default: false });

const type = ref<string | number | null>('performance_bond');
const amount = ref('');

watch(open, (isOpen) => {
    if (isOpen) {
        type.value = guarantee?.type ?? 'performance_bond';
        amount.value = guarantee?.amount_input ?? '';
    }
});
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>{{
                    guarantee ? 'Edit guarantee' : 'Record a guarantee'
                }}</DialogTitle>
                <DialogDescription>
                    Guarantees expiring within 30 days are flagged on the
                    project.
                </DialogDescription>
            </DialogHeader>
            <Form
                v-bind="
                    guarantee
                        ? ProjectGuaranteeController.update.form({
                              project: projectId,
                              guarantee: guarantee.id,
                          })
                        : ProjectGuaranteeController.store.form(projectId)
                "
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <div class="grid gap-1.5">
                    <Label for="guarantee_type">Type</Label>
                    <SearchableSelect
                        id="guarantee_type"
                        name="type"
                        v-model="type"
                        :options="types"
                        search-placeholder="Search guarantee types…"
                    />
                    <InputError :message="errors.type" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="guarantee_reference">Reference</Label>
                        <Input
                            id="guarantee_reference"
                            name="reference"
                            :default-value="guarantee?.reference ?? ''"
                        />
                        <InputError :message="errors.reference" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="guarantee_issuer">Bank or insurer</Label>
                        <Input
                            id="guarantee_issuer"
                            name="issuer"
                            :default-value="guarantee?.issuer ?? ''"
                        />
                        <InputError :message="errors.issuer" />
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="guarantee_amount">Amount</Label>
                    <AmountInput
                        id="guarantee_amount"
                        name="amount"
                        v-model="amount"
                        :invalid="!!errors.amount"
                    />
                    <InputError :message="errors.amount" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="guarantee_issued_on">Issued on</Label>
                        <Input
                            id="guarantee_issued_on"
                            name="issued_on"
                            type="date"
                            :default-value="guarantee?.issued_on ?? ''"
                        />
                        <InputError :message="errors.issued_on" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="guarantee_expires_on">Expires on</Label>
                        <Input
                            id="guarantee_expires_on"
                            name="expires_on"
                            type="date"
                            required
                            :default-value="guarantee?.expires_on ?? ''"
                        />
                        <InputError :message="errors.expires_on" />
                    </div>
                </div>
                <div v-if="guarantee" class="grid gap-1.5">
                    <Label for="guarantee_released_on"
                        >Released on (returned or no longer needed)</Label
                    >
                    <Input
                        id="guarantee_released_on"
                        name="released_on"
                        type="date"
                        :default-value="guarantee.released_on ?? ''"
                    />
                    <InputError :message="errors.released_on" />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="processing">{{
                        guarantee ? 'Save guarantee' : 'Record guarantee'
                    }}</Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
