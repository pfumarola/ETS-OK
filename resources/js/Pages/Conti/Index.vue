<script setup>
import { PlusIcon, PencilSquareIcon, TrashIcon, FunnelIcon, ArrowLeftIcon, ArrowRightIcon } from '@heroicons/vue/24/outline';
import { reactive } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({ conti: Object, filters: Object });

const form = reactive({
    search: props.filters?.search ?? '',
});

const search = () => router.get(route('conti.index'), form);

function tipoLabel(type) {
    const labels = { cassa: 'Cassa', banca: 'Banca', altro: 'Altro' };
    return labels[type] ?? type;
}

function canDelete(c) {
    return (c.movimenti_count ?? 0) === 0 && (c.incassi_count ?? 0) === 0;
}
function deleteConto(conto) {
    if (!canDelete(conto)) return;
    if (!confirm('Eliminare il conto "' + conto.name + '"?')) return;
    router.delete(route('conti.destroy', conto.id));
}
</script>

<template>
    <AppLayout title="Conti tesoreria">
        <Head title="Conti tesoreria" />
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Conti tesoreria</h2>
                <Link :href="route('conti.create')">
                    <PrimaryButton><PlusIcon class="size-4 me-2" aria-hidden="true" />Nuovo conto</PrimaryButton>
                </Link>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <form @submit.prevent="search" class="mb-4 flex flex-wrap gap-2 items-end">
                    <div class="min-w-[200px]">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Cerca (nome o codice)</label>
                        <TextInput v-model="form.search" type="text" class="block w-full" placeholder="Nome, codice..." />
                    </div>
                    <PrimaryButton type="submit"><FunnelIcon class="size-4 me-2" aria-hidden="true" />Filtra</PrimaryButton>
                </form>
                <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase whitespace-nowrap">Nome</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase whitespace-nowrap">Codice</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase whitespace-nowrap">Tipo</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase whitespace-nowrap">IBAN</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase whitespace-nowrap">Ordine</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase whitespace-nowrap">Stato</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase whitespace-nowrap">Movimenti</th>
                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase whitespace-nowrap">Azioni</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="c in (conti.data || conti)" :key="c.id">
                                <td class="px-4 py-2 font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ c.name }}</td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ c.code || '—' }}</td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ tipoLabel(c.type) }}</td>
                                <td class="px-4 py-2 whitespace-nowrap font-mono text-sm">{{ c.type === 'banca' ? (c.iban || '—') : '—' }}</td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ c.ordine ?? 0 }}</td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ c.attivo ? 'Attivo' : 'Non attivo' }}</td>
                                <td class="px-4 py-2 whitespace-nowrap">{{ c.movimenti_count ?? 0 }}</td>
                                <td class="px-4 py-2 text-right whitespace-nowrap">
                                    <Link :href="route('conti.edit', c.id)" class="inline-flex items-center gap-1 text-sm text-indigo-600 dark:text-indigo-400 hover:underline me-2"><PencilSquareIcon class="size-4" aria-hidden="true" />Modifica</Link>
                                    <button
                                        v-if="canDelete(c)"
                                        type="button"
                                        class="inline-flex items-center gap-1 text-sm text-red-600 dark:text-red-400 hover:underline"
                                        @click="deleteConto(c)"
                                    >
                                        <TrashIcon class="size-4" aria-hidden="true" />Elimina
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    </div>
                    <p v-if="!(conti.data || conti)?.length" class="px-4 py-8 text-center text-gray-500">Nessun conto. <Link :href="route('conti.create')" class="text-indigo-600 dark:text-indigo-400 hover:underline">Aggiungi il primo conto</Link>.</p>
                    <div v-if="conti.prev_page_url || conti.next_page_url" class="px-4 py-2 border-t flex justify-between">
                        <Link v-if="conti.prev_page_url" :href="conti.prev_page_url" class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 hover:underline"><ArrowLeftIcon class="size-4" aria-hidden="true" />Indietro</Link>
                        <span v-else></span>
                        <Link v-if="conti.next_page_url" :href="conti.next_page_url" class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 hover:underline">Avanti<ArrowRightIcon class="size-4" aria-hidden="true" /></Link>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
