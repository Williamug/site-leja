<script setup lang="ts">
import { computed } from 'vue';
import PageContent from '@/components/PageContent.vue';
import PageHeader from '@/components/PageHeader.vue';
import Panel from '@/components/Panel.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

const { isCurrentOrParentUrl } = useCurrentUrl();

const tabs = computed(() =>
    [
        { title: 'Profile', href: toUrl(editProfile()) },
        { title: 'Security', href: toUrl(editSecurity()) },
        { title: 'Appearance', href: toUrl(editAppearance()) },
    ].map((tab) => ({ ...tab, current: isCurrentOrParentUrl(tab.href) })),
);
</script>

<template>
    <PageHeader title="Your account" :tabs="tabs" width="form" />
    <PageContent width="form">
        <Panel padded>
            <div class="flex flex-col gap-10">
                <slot />
            </div>
        </Panel>
    </PageContent>
</template>
