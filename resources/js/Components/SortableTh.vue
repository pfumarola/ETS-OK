<script setup>
import { ChevronUpIcon, ChevronDownIcon, ChevronUpDownIcon } from '@heroicons/vue/24/outline';
import { computed } from 'vue';

const props = defineProps({
    field: { type: String, required: true },
    label: { type: String, required: true },
    current: { type: Object, default: () => ({}) },
    align: { type: String, default: 'left' }, // left | right
});

const emit = defineEmits(['sort']);

const isActive = computed(() => (props.current?.sort ?? '') === props.field);
const direction = computed(() => (props.current?.direction === 'desc' ? 'desc' : 'asc'));

const alignClass = computed(() =>
    props.align === 'right' ? 'text-right' : 'text-left',
);

function onClick() {
    emit('sort', props.field);
}
</script>

<template>
    <th
        class="px-4 py-2 text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider"
        :class="alignClass"
    >
        <button
            type="button"
            class="inline-flex items-center gap-1 group hover:text-gray-700 dark:hover:text-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 rounded"
            :class="align === 'right' ? 'flex-row-reverse' : ''"
            @click="onClick"
        >
            <span>{{ label }}</span>
            <span class="inline-flex shrink-0 text-gray-400 dark:text-gray-500 group-hover:text-gray-600 dark:group-hover:text-gray-300" aria-hidden="true">
                <ChevronUpIcon v-if="isActive && direction === 'asc'" class="size-3.5" />
                <ChevronDownIcon v-else-if="isActive && direction === 'desc'" class="size-3.5" />
                <ChevronUpDownIcon v-else class="size-3.5 opacity-50" />
            </span>
            <span class="sr-only">
                <template v-if="isActive">ordinato {{ direction === 'asc' ? 'ascendente' : 'discendente' }}, clicca per invertire</template>
                <template v-else>ordina per {{ label }}</template>
            </span>
        </button>
    </th>
</template>
