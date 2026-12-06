<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import AcceptInvitationController from '@/actions/App/Http/Controllers/Access/AcceptInvitationController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';

defineOptions({
    layout: {
        title: 'Join your company',
        description: 'Choose a password to accept the invitation',
    },
});

defineProps<{
    token: string;
    invitation: {
        name: string;
        email: string;
        company: string;
        role: string;
    } | null;
}>();
</script>

<template>
    <Head title="Accept invitation" />

    <div v-if="!invitation" class="grid gap-4 text-center">
        <p>
            This invitation can't be used: it has expired, was cancelled, or was
            already accepted.
        </p>
        <p class="text-small text-ink-2">
            Ask whoever invited you to send a new one.
        </p>
        <TextLink :href="login()">Go to sign in</TextLink>
    </div>

    <Form
        v-else
        v-bind="AcceptInvitationController.store.form(token)"
        :reset-on-error="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-6">
            <p class="text-center">
                {{ invitation.name }}, you've been invited to
                <b class="font-semibold">{{ invitation.company }}</b> as
                {{ invitation.role }}.
            </p>

            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    :model-value="invitation.email"
                    autocomplete="email"
                    readonly
                />
            </div>

            <div class="grid gap-2">
                <Label for="password">Password</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    autofocus
                    required
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirm password</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button type="submit" class="w-full" :disabled="processing">
                <Spinner v-if="processing" />
                Accept and sign in
            </Button>
        </div>
    </Form>
</template>
