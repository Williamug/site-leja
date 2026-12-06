<script setup lang="ts">
import { Check, ChevronsUpDown, Search } from '@lucide/vue';
import {
    ListboxContent,
    ListboxFilter,
    ListboxItem,
    ListboxItemIndicator,
    ListboxRoot,
    PopoverContent,
    PopoverPortal,
    PopoverRoot,
    PopoverTrigger,
} from 'reka-ui';
import { computed, ref, useAttrs, watch } from 'vue';
import { cn } from '@/lib/utils';

type OptionValue = string | number;

/**
 * The one dropdown for the app: a button showing the choice, opening a list
 * with a search box at the top. Type to filter, arrow keys to move, Enter to
 * choose. It submits with Inertia's <Form> through a hidden input named
 * `name`, so it drops into any form a native select would.
 *
 * With a `placeholder`, the field can be left empty: the first option clears
 * it and the model becomes null.
 *
 * `class` sizes the field (it replaces the default full width, so `w-48`
 * works); every other attribute, such as `aria-label`, goes on the button.
 */
defineOptions({ inheritAttrs: false });

const attrs = useAttrs();
const rootClass = computed(() =>
    cn('w-full', attrs.class as string | undefined),
);
const buttonAttrs = computed(() => {
    const { class: _class, ...rest } = attrs;

    return rest;
});

const {
    id,
    name,
    options,
    placeholder,
    searchPlaceholder = 'Search…',
    invalid = false,
    disabled = false,
} = defineProps<{
    id?: string;
    name?: string;
    options: { value: OptionValue; label: string }[];
    placeholder?: string;
    searchPlaceholder?: string;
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

const selected = computed(() =>
    options.find((option) => option.value === model.value),
);

const filteredOptions = computed(() => {
    const term = query.value.trim().toLowerCase();

    return term === ''
        ? options
        : options.filter((option) => option.label.toLowerCase().includes(term));
});

function choose(value: unknown): void {
    if (value === undefined) {
        return;
    }

    model.value = value === NONE ? null : (value as OptionValue);
    open.value = false;
}
</script>

<template>
    <div :class="rootClass">
        <PopoverRoot v-model:open="open">
            <PopoverTrigger as-child>
                <button
                    v-bind="buttonAttrs"
                    :id="id"
                    type="button"
                    role="combobox"
                    :aria-expanded="open"
                    :aria-invalid="invalid || undefined"
                    :disabled="disabled"
                    class="flex h-10 w-full items-center justify-between gap-2 rounded border bg-surface px-2.5 text-left text-body disabled:bg-canvas disabled:opacity-70"
                    :class="invalid ? 'border-status-red' : 'border-field'"
                >
                    <span
                        class="truncate"
                        :class="selected ? 'text-ink' : 'text-ink-2'"
                        >{{ selected?.label ?? placeholder ?? 'Select…' }}</span
                    >
                    <ChevronsUpDown
                        class="size-4 shrink-0 text-ink-2"
                        :stroke-width="1.75"
                    />
                </button>
            </PopoverTrigger>

            <PopoverPortal>
                <PopoverContent
                    align="start"
                    :side-offset="4"
                    class="z-50 w-(--reka-popover-trigger-width) min-w-56 overflow-hidden rounded border border-rule bg-surface text-body text-ink shadow-overlay"
                >
                    <ListboxRoot
                        :model-value="model ?? NONE"
                        highlight-on-hover
                        @update:model-value="choose"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-rule px-3"
                        >
                            <Search
                                class="size-4 shrink-0 text-ink-2"
                                :stroke-width="1.75"
                            />
                            <ListboxFilter
                                v-model="query"
                                auto-focus
                                :placeholder="searchPlaceholder"
                                class="h-10 min-w-0 flex-1 bg-transparent outline-none placeholder:text-ink-2"
                            />
                        </div>
                        <ListboxContent class="max-h-64 overflow-y-auto py-1">
                            <p
                                v-if="filteredOptions.length === 0"
                                class="px-3 py-2 text-small text-ink-2"
                            >
                                No matches.
                            </p>
                            <ListboxItem
                                v-if="placeholder !== undefined && query === ''"
                                :value="NONE"
                                class="flex cursor-default items-center px-3 py-2 text-ink-2 data-[highlighted]:bg-surface-hover"
                            >
                                {{ placeholder }}
                            </ListboxItem>
                            <ListboxItem
                                v-for="option in filteredOptions"
                                :key="option.value"
                                :value="option.value"
                                class="flex cursor-default items-center justify-between gap-3 px-3 py-2 data-[highlighted]:bg-surface-hover"
                            >
                                <span>{{ option.label }}</span>
                                <ListboxItemIndicator>
                                    <Check class="size-4" :stroke-width="2" />
                                </ListboxItemIndicator>
                            </ListboxItem>
                        </ListboxContent>
                    </ListboxRoot>
                </PopoverContent>
            </PopoverPortal>
        </PopoverRoot>
        <input v-if="name" type="hidden" :name="name" :value="model ?? ''" />
    </div>
</template>
