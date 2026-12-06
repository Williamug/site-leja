<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import type { FormComponentProps } from '@inertiajs/core';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { SupplierFormValues } from '@/types';

/**
 * The supplier details form, shared by Create and Edit. Payment details are
 * shown only to people who may see them (suppliers.view-bank-details); for
 * anyone else the fields are absent and the stored details stay as they are.
 */
const {
    values,
    categories,
    canEnterPaymentDetails,
    action,
    cancelHref,
    submitLabel,
    editing = false,
} = defineProps<{
    values: SupplierFormValues;
    categories: string[];
    canEnterPaymentDetails: boolean;
    action: Pick<FormComponentProps, 'action' | 'method'>;
    cancelHref: string;
    submitLabel: string;
    editing?: boolean;
}>();
</script>

<template>
    <Form
        v-bind="action"
        class="flex flex-col gap-5"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-1.5">
            <Label for="name">Business name</Label>
            <Input
                id="name"
                name="name"
                :default-value="values.name"
                required
                :aria-invalid="!!errors.name || undefined"
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="grid gap-1.5">
                <Label for="category">Category</Label>
                <Input
                    id="category"
                    name="category"
                    list="supplier-categories"
                    placeholder="e.g. Cement, Steel & hardware"
                    :default-value="values.category ?? ''"
                />
                <datalist id="supplier-categories">
                    <option
                        v-for="category in categories"
                        :key="category"
                        :value="category"
                    />
                </datalist>
                <InputError :message="errors.category" />
            </div>
            <div class="grid gap-1.5">
                <Label for="tin">TIN</Label>
                <Input
                    id="tin"
                    name="tin"
                    inputmode="numeric"
                    placeholder="10 digits"
                    :default-value="values.tin ?? ''"
                    :aria-invalid="!!errors.tin || undefined"
                />
                <InputError :message="errors.tin" />
            </div>
        </div>

        <fieldset class="flex flex-col gap-5 border-t border-rule-2 pt-5">
            <legend class="caption mb-1 bg-surface pr-2">Contact</legend>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="contact_person">Contact person</Label>
                    <Input
                        id="contact_person"
                        name="contact_person"
                        :default-value="values.contact_person ?? ''"
                    />
                    <InputError :message="errors.contact_person" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="phone">Phone</Label>
                    <Input
                        id="phone"
                        name="phone"
                        type="tel"
                        placeholder="e.g. 0772 418 230"
                        :default-value="values.phone ?? ''"
                        :aria-invalid="!!errors.phone || undefined"
                    />
                    <InputError :message="errors.phone" />
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="email">Email</Label>
                    <Input
                        id="email"
                        name="email"
                        type="email"
                        :default-value="values.email ?? ''"
                    />
                    <InputError :message="errors.email" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="address">Physical address</Label>
                    <Input
                        id="address"
                        name="address"
                        placeholder="e.g. Kisenyi, Kampala"
                        :default-value="values.address ?? ''"
                    />
                    <InputError :message="errors.address" />
                </div>
            </div>
        </fieldset>

        <fieldset class="flex flex-col gap-5 border-t border-rule-2 pt-5">
            <legend class="caption mb-1 bg-surface pr-2">Payment</legend>

            <div class="grid gap-1.5">
                <Label for="payment_terms">Payment terms</Label>
                <Input
                    id="payment_terms"
                    name="payment_terms"
                    placeholder="e.g. 60 days · consumables cash on delivery"
                    :default-value="values.payment_terms ?? ''"
                />
                <InputError :message="errors.payment_terms" />
            </div>

            <template v-if="canEnterPaymentDetails && values.payment_details">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="bank_name">Bank</Label>
                        <Input
                            id="bank_name"
                            name="payment_details[bank_name]"
                            :default-value="values.payment_details.bank_name"
                        />
                        <InputError
                            :message="errors['payment_details.bank_name']"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="account_number">Account number</Label>
                        <Input
                            id="account_number"
                            name="payment_details[account_number]"
                            :default-value="
                                values.payment_details.account_number
                            "
                        />
                        <InputError
                            :message="errors['payment_details.account_number']"
                        />
                    </div>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="account_name">Account name</Label>
                        <Input
                            id="account_name"
                            name="payment_details[account_name]"
                            :default-value="values.payment_details.account_name"
                        />
                        <InputError
                            :message="errors['payment_details.account_name']"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="mobile_money_number"
                            >Mobile money number</Label
                        >
                        <Input
                            id="mobile_money_number"
                            name="payment_details[mobile_money_number]"
                            type="tel"
                            :default-value="
                                values.payment_details.mobile_money_number
                            "
                        />
                        <InputError
                            :message="
                                errors['payment_details.mobile_money_number']
                            "
                        />
                    </div>
                </div>
                <p class="text-small text-ink-2">
                    Payment details are encrypted and shown only to Finance and
                    Directors. Every change to them is recorded in the audit
                    trail.
                </p>
            </template>
            <p v-else class="text-small text-ink-2">
                Bank and mobile money details are entered by Finance.
            </p>
        </fieldset>

        <label
            v-if="editing"
            class="flex items-center gap-2 border-t border-rule-2 pt-5"
        >
            <input type="hidden" name="is_active" value="0" />
            <input
                type="checkbox"
                name="is_active"
                value="1"
                :checked="values.is_active"
                class="size-4 accent-ink"
            />
            Active. Untick to switch the supplier off: it stays on past records
            but can't be chosen for new ones.
        </label>

        <div class="flex items-center gap-2.5 border-t border-rule-2 pt-5">
            <Button type="submit" :disabled="processing">{{
                submitLabel
            }}</Button>
            <Button variant="outline" as-child>
                <Link :href="cancelHref">Cancel</Link>
            </Button>
        </div>
    </Form>
</template>
