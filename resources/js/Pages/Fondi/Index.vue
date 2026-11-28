<script setup>
import { PlusIcon, PencilSquareIcon, TrashIcon, FunnelIcon, ArrowLeftIcon, ArrowRightIcon, EyeIcon } from '@heroicons/vue/24/outline';
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import SortableTh from '@/Components/SortableTh.vue';
import { useTableSort } from '@/Composables/useTableSort.js';

const props = defineProps({ fondi: Object, nonAssegnato: Object, filters: Object });

const form = reactive({
    search: props.filters?.search ?? '',
    sort: props.filters?.sort ?? '',
    direction: props.filters?.direction ?? '',
});

const { sortBy } = useTableSort('fondi.index', () => form);

const search = () => router.get(route('fondi.index'), form);

function formatAmount(val) {
    const n = Number(val ?? 0);
    return '€ ' + n.toFixed(2);
}

function canDelete(f) {
    return (f.movimenti_count ?? 0) === 0;
}

function deleteFondo(fondo) {
    if (!canDelete(fondo)) return;
    if (!confirm('Eliminare il fondo "' + fondo.name + '"?')) return;
    router.delete(route('fondi.destroy', fondo.id));
}
</script>

<template>
    <AppLayout title="Fondi">
        <Head title="Fondi" />
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Fondi</h2>
                <Link :href="route('fondi.create')">
                    <PrimaryButton><PlusIcon class="size-4 me-2" aria-hidden="true" />Nuovo fondo</PrimaryButton>
                </Link>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
                <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                    Divisioni logiche della liquidità, indipendenti dai conti di tesoreria. Etichetta i movimenti di prima nota con un fondo per seguirne il saldo.
                </p>
                <form @submit.prevent="search" class="mb-4 flex flex-wrap gap-2 items-end">
                    <div class="min-w-[200px]">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Cerca (nome o codice)</label>
                        <TextInput v-model="form.search" type="text" class="block w-full" placeholder="Nome, codice..." />
                    </div>
                    <PrimaryButton type="submit"><FunnelIcon class="size-4 me-2" aria-hidden="true" />Filtra</PrimaryButton>
                </form>
                <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <SortableTh field="name" label="Nome" :current="form" @sort="sortBy" />
                                <SortableTh field="code" label="Codice" :current="form" @sort="sortBy" />
                                <SortableTh field="saldo" label="Saldo" align="right" :current="form" @sort="sortBy" />
                                <SortableTh field="movimenti" label="Movimenti" :current="form" @sort="sortBy" />
                                <SortableTh field="attivo" label="Stato" :current="form" @sort="sortBy" />
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Azioni</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="nonAssegnato" class="bg-gray-50/80 dark:bg-gray-700/40">
                                <td class="px-4 py-2 font-medium text-gray-600 dark:text-gray-300 italic">
                                    <Link :href="route('fondi.non-assegnato')" class="text-indigo-600 dark:text-indigo-400 hover:underline not-italic">{{ nonAssegnato.name }}</Link>
                                </td>
                                <td class="px-4 py-2 text-gray-500 dark:text-gray-400">—</td>
                                <td class="px-4 py-2 text-right" :class="Number(nonAssegnato.saldo ?? 0) >= 0 ? 'text-green-600' : 'text-red-600'">{{ formatAmount(nonAssegnato.saldo) }}</td>
                                <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ nonAssegnato.movimenti_count ?? 0 }}</td>
                                <td class="px-4 py-2 text-gray-500 dark:text-gray-400">Virtuale</td>
                                <td class="px-4 py-2 text-right">
                                    <Link :href="route('fondi.non-assegnato')" class="inline-flex items-center gap-1 text-sm text-indigo-600 dark:text-indigo-400 hover:underline"><EyeIcon class="size-4" aria-hidden="true" />Dettaglio</Link>
                                </td>
                            </tr>
                            <tr v-for="f in (fondi.data || fondi)" :key="f.id">
                                <td class="px-4 py-2 font-medium text-gray-900 dark:text-gray-100">
                                    <Link :href="route('fondi.show', f.id)" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ f.name }}</Link>
                                </td>
                                <td class="px-4 py-2">{{ f.code || '—' }}</td>
                                <td class="px-4 py-2 text-right" :class="Number(f.saldo ?? 0) >= 0 ? 'text-green-600' : 'text-red-600'">{{ formatAmount(f.saldo) }}</td>
                                <td class="px-4 py-2">{{ f.movimenti_count ?? 0 }}</td>
                                <td class="px-4 py-2">{{ f.attivo ? 'Attivo' : 'Non attivo' }}</td>
                                <td class="px-4 py-2 text-right">
                                    <Link :href="route('fondi.show', f.id)" class="inline-flex items-center gap-1 text-sm text-indigo-600 dark:text-indigo-400 hover:underline me-2"><EyeIcon class="size-4" aria-hidden="true" />Dettaglio</Link>
                                    <Link :href="route('fondi.edit', f.id)" class="inline-flex items-center gap-1 text-sm text-indigo-600 dark:text-indigo-400 hover:underline me-2"><PencilSquareIcon class="size-4" aria-hidden="true" />Modifica</Link>
                                    <button
                                        v-if="canDelete(f)"
                                        type="button"
                                        class="inline-flex items-center gap-1 text-sm text-red-600 dark:text-red-400 hover:underline"
                                        @click="deleteFondo(f)"
                                    >
                                        <TrashIcon class="size-4" aria-hidden="true" />Elimina
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-if="!(fondi.data || fondi)?.length" class="px-4 py-8 text-center text-gray-500">Nessun fondo creato. I movimenti senza etichetta restano in <Link :href="route('fondi.non-assegnato')" class="text-indigo-600 dark:text-indigo-400 hover:underline">Non assegnato</Link>. <Link :href="route('fondi.create')" class="text-indigo-600 dark:text-indigo-400 hover:underline">Aggiungi un fondo</Link>.</p>
                    <div v-if="fondi.prev_page_url || fondi.next_page_url" class="px-4 py-2 border-t flex justify-between">
                        <Link v-if="fondi.prev_page_url" :href="fondi.prev_page_url" class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 hover:underline"><ArrowLeftIcon class="size-4" aria-hidden="true" />Indietro</Link>
                        <span v-else></span>
                        <Link v-if="fondi.next_page_url" :href="fondi.next_page_url" class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 hover:underline">Avanti<ArrowRightIcon class="size-4" aria-hidden="true" /></Link>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
