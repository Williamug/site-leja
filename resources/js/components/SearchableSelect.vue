<script setup lang="ts">
import { Check, ChevronDown } from '@lucide/vue';
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxTrigger,
    ComboboxViewport,
} from 'reka-ui';
import { computed, ref, watch } from 'vue';

type OptionValue = string | number;

/**
 * The one dropdown for the app: type to filter, arrow keys to move, Enter to
 * choose. It submits with Inertia's <Form> through a hidden input named
 * `name`, so it drops into any form a native select would.
 *
 * With a `placeholder`, the field can also be left empty: the first option
 * clears it, and the model becomes null.
 */
const {
    id,
    name,
    options,
    placeholder,
    invalid = false,
    disabled = false,
} = defineProps<{
    id?: string;
    name?: string;
    options: { value: OptionValue; label: string }[];
    placeholder?: string;
    invalid?: boolean;
    disabled?: boolean;
}>();

const model = defineModel<OptionValue | null>({ default: null });

/** reka-ui items need a non-null value, so "none" is an empty string. */
const NONE = '';

const open = ref(false);
const query = ref('');

watch(open, (isOpen) => {
    if (isOpen) {
        query.value = '';
    }
});

const selection = computed<OptionValue>({
    get: () => model.value ?? NONE,
    set: (value) => {
        model.value = value === NONE ? null : value;
    },
});

const filteredOptions = computed(() => {
    const term = query.value.trim().toLowerCase();

    return term === ''
        ? options
        : options.filter((option) => option.label.toLowerCase().includes(term));
});

function labelFor(value: OptionValue): string {
    return options.find((option) => option.value === value)?.label ?? '';
}

function onInput(event: Event): void {
    query.value = (event.target as HTMLInputElement).value;
}
</script>

<template>
    <div class="relative w-full">
        <ComboboxRoot
            v-model="selection"
            v-model:open="open"
            ignore-filter
            open-on-click
            :disabled="disabled"
        >
            <ComboboxAnchor
                class="flex h-10 w-full items-center rounded border bg-surface text-body text-ink"
                :class="[
                    invalid ? 'border-status-red' : 'border-field',
                    disabled ? 'bg-canvas opacity-70' : '',
                ]"
            >
                <ComboboxInput
                    :id="id"
                    :display-value="labelFor"
                    :placeholder="placeholder ?? 'Search…'"
                    :aria-invalid="invalid || undefined"
                    autocomplete="off"
                    class="h-full min-w-0 flex-1 bg-transparent px-2.5 outline-none placeholder:text-ink-2/70"
                    @input="onInput"
                />
                <ComboboxTrigger
                    class="flex h-full items-center px-2 text-ink-2"
                    aria-label="Show options"
                >
                    <ChevronDown class="size-4" :stroke-width="1.75" />
                </ComboboxTrigger>
            </ComboboxAnchor>

            <ComboboxPortal>
                <ComboboxContent
                    position="popper"
                    :side-offset="4"
                    class="z-50 max-h-72 w-(--reka-combobox-trigger-width) min-w-48 overflow-hidden rounded border border-rule bg-surface text-body text-ink shadow-overlay"
                >
                    <ComboboxViewport class="max-h-72 overflow-y-auto py-1">
                        <ComboboxEmpty class="px-3 py-2 text-small text-ink-2">
                            No matches.
                        </ComboboxEmpty>
                        <ComboboxItem
                            v-if="placeholder !== undefined && query === ''"
                            :value="NONE"
                            class="flex cursor-default items-center justify-between px-3 py-2 text-ink-2 data-[highlighted]:bg-surface-hover"
                        >
                            {{ placeholder }}
                        </ComboboxItem>
                        <ComboboxItem
                            v-for="option in filteredOptions"
                            :key="option.value"
                            :value="option.value"
                            class="flex cursor-default items-center justify-between gap-3 px-3 py-2 data-[highlighted]:bg-surface-hover"
                        >
                            <span>{{ option.label }}</span>
                            <ComboboxItemIndicator>
                                <Check class="size-4" :stroke-width="2" />
                            </ComboboxItemIndicator>
                        </ComboboxItem>
                    </ComboboxViewport>
                </ComboboxContent>
            </ComboboxPortal>
        </ComboboxRoot>
        <input v-if="name" type="hidden" :name="name" :value="model ?? ''" />
    </div>
</template>
