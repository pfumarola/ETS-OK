<script setup>
import { computed, ref } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    suggestions: { type: Array, default: () => [] },
    error: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const draft = ref('');

const selected = computed(() => (props.modelValue ?? []).map((n) => String(n).toUpperCase()));

const availableSuggestions = computed(() => {
    const selectedSet = new Set(selected.value);
    return (props.suggestions ?? [])
        .map((t) => (typeof t === 'string' ? t : t.name))
        .filter((name) => name && !selectedSet.has(String(name).toUpperCase()));
});

function normalize(name) {
    return String(name ?? '').trim().toUpperCase();
}

function addTag(raw) {
    const name = normalize(raw);
    if (!name || name.length > 50) return;
    if (selected.value.includes(name)) {
        draft.value = '';
        return;
    }
    emit('update:modelValue', [...selected.value, name]);
    draft.value = '';
}

function removeTag(name) {
    const upper = normalize(name);
    emit('update:modelValue', selected.value.filter((t) => t !== upper));
}

function onKeydown(e) {
    if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        addTag(draft.value);
    } else if (e.key === 'Backspace' && draft.value === '' && selected.value.length) {
        removeTag(selected.value[selected.value.length - 1]);
    }
}
</script>

<template>
    <div>
        <InputLabel for="member-tags-input" value="Etichette" />
        <div class="mt-1 flex flex-wrap gap-1.5 rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-2 py-2 shadow-sm focus-within:ring-1 focus-within:ring-indigo-500 focus-within:border-indigo-500">
            <span
                v-for="tag in selected"
                :key="tag"
                class="inline-flex items-center gap-1 rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 px-2 py-0.5 text-xs font-medium"
            >
                {{ tag }}
                <button type="button" class="hover:text-indigo-950 dark:hover:text-white" :aria-label="'Rimuovi ' + tag" @click="removeTag(tag)">&times;</button>
            </span>
            <TextInput
                id="member-tags-input"
                v-model="draft"
                type="text"
                maxlength="50"
                class="!mt-0 !shadow-none border-0 focus:!ring-0 flex-1 min-w-[8rem] !py-0.5"
                placeholder="Scrivi e premi Invio…"
                @keydown="onKeydown"
                @blur="addTag(draft)"
            />
        </div>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Digita un nome (es. VGF26) e premi Invio per aggiungerlo. Se non esiste verrà creata al salvataggio.</p>
        <div v-if="availableSuggestions.length" class="mt-2 flex flex-wrap gap-1.5">
            <button
                v-for="name in availableSuggestions"
                :key="name"
                type="button"
                class="rounded border border-gray-300 dark:border-gray-600 px-2 py-0.5 text-xs text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700"
                @click="addTag(name)"
            >
                + {{ name }}
            </button>
        </div>
        <p v-if="error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ error }}</p>
    </div>
</template>
