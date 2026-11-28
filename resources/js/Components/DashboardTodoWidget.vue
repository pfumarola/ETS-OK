<script setup>
import { Bars3Icon, PlusIcon, TrashIcon } from '@heroicons/vue/24/outline';
import { router } from '@inertiajs/vue3';
import Sortable from 'sortablejs';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    todos: { type: Array, default: () => [] },
});

const title = ref('');
const listEl = ref(null);
const items = ref([]);
let sortable = null;

function syncItems() {
    items.value = (props.todos || []).map((t) => ({ ...t }));
}

watch(() => props.todos, () => {
    syncItems();
    nextTick(() => initSortable());
}, { deep: true });

function initSortable() {
    if (sortable) {
        sortable.destroy();
        sortable = null;
    }
    if (!listEl.value) return;

    sortable = Sortable.create(listEl.value, {
        handle: '.todo-drag-handle',
        animation: 150,
        onEnd() {
            const ids = Array.from(listEl.value.querySelectorAll('[data-todo-id]'))
                .map((el) => Number(el.getAttribute('data-todo-id')));
            router.put(route('dashboard.todos.reorder'), { ids }, {
                preserveScroll: true,
                preserveState: true,
            });
        },
    });
}

onMounted(() => {
    syncItems();
    nextTick(() => initSortable());
});

onBeforeUnmount(() => {
    if (sortable) {
        sortable.destroy();
        sortable = null;
    }
});

function addTodo() {
    const value = title.value.trim();
    if (!value) return;
    router.post(route('dashboard.todos.store'), { title: value }, {
        preserveScroll: true,
        onSuccess: () => { title.value = ''; },
    });
}

function toggleDone(todo) {
    router.patch(route('dashboard.todos.update', todo.id), { done: !todo.done }, {
        preserveScroll: true,
        preserveState: true,
    });
}

function removeTodo(todo) {
    if (!confirm('Eliminare questo task?')) return;
    router.delete(route('dashboard.todos.destroy', todo.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-4">
        <h3 class="text-base font-medium text-gray-900 dark:text-gray-100 mb-3">To do</h3>

        <form class="mb-3 flex flex-wrap gap-2" @submit.prevent="addTodo">
            <input
                v-model="title"
                type="text"
                maxlength="255"
                placeholder="Nuovo task…"
                class="flex-1 min-w-[12rem] rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm text-sm"
            />
            <PrimaryButton type="submit">
                <PlusIcon class="size-4 me-1" aria-hidden="true" />Aggiungi
            </PrimaryButton>
        </form>

        <ul ref="listEl" class="divide-y divide-gray-200 dark:divide-gray-700">
            <li
                v-for="todo in items"
                :key="todo.id"
                :data-todo-id="todo.id"
                class="flex items-center gap-2 py-2 first:pt-0 last:pb-0"
            >
                <button
                    type="button"
                    class="todo-drag-handle shrink-0 cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-600 dark:hover:text-gray-300"
                    aria-label="Trascina per riordinare"
                >
                    <Bars3Icon class="size-4" aria-hidden="true" />
                </button>
                <input
                    type="checkbox"
                    class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500 dark:bg-gray-700"
                    :checked="todo.done"
                    :aria-label="'Segna come ' + (todo.done ? 'da fare' : 'fatto')"
                    @change="toggleDone(todo)"
                />
                <span
                    class="flex-1 text-sm"
                    :class="todo.done ? 'line-through text-gray-400 dark:text-gray-500' : 'text-gray-900 dark:text-gray-100'"
                >{{ todo.title }}</span>
                <button
                    type="button"
                    class="shrink-0 text-gray-400 hover:text-red-600 dark:hover:text-red-400"
                    aria-label="Elimina task"
                    @click="removeTodo(todo)"
                >
                    <TrashIcon class="size-4" aria-hidden="true" />
                </button>
            </li>
        </ul>
        <p v-if="!items.length" class="py-1.5 text-sm text-gray-500 dark:text-gray-400">Nessun task.</p>
    </div>
</template>
