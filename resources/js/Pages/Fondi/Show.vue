<script setup>
import { PencilSquareIcon, ArrowLeftIcon, ArrowRightIcon, TrashIcon } from '@heroicons/vue/24/outline';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({ fondo: Object, saldo: Number, movimenti: Object });

function formatAmount(val) {
    const n = Number(val ?? 0);
    return '€ ' + n.toFixed(2);
}

function eliminaFondo() {
    if ((props.movimenti?.total ?? 0) > 0) {
        alert('Impossibile eliminare il fondo: ha movimenti collegati.');
        return;
    }
    if (!confirm('Eliminare il fondo "' + props.fondo.name + '"?')) return;
    router.delete(route('fondi.destroy', props.fondo.id));
}
</script>

<template>
    <AppLayout title="Fondo">
        <Head :title="fondo.name" />
        <template #header>
            <div class="flex justify-between items-center flex-wrap gap-2">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">{{ fondo.name }}</h2>
                <div class="flex items-center gap-2">
                    <Link :href="route('fondi.index')" class="inline-flex items-center gap-1 px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">
                        <ArrowLeftIcon class="size-4" aria-hidden="true" />Elenco
                    </Link>
                    <template v-if="!fondo.virtual">
                        <Link :href="route('fondi.edit', fondo.id)" class="inline-flex items-center gap-1 px-3 py-2 rounded-md text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">
                            <PencilSquareIcon class="size-4" aria-hidden="true" />Modifica
                        </Link>
                        <button
                            v-if="(movimenti?.total ?? 0) === 0"
                            type="button"
                            @click="eliminaFondo"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-md text-sm font-medium text-red-700 dark:text-red-300 bg-white dark:bg-gray-800 border border-red-300 dark:border-red-700 hover:bg-red-50 dark:hover:bg-red-900/20"
                        >
                            <TrashIcon class="size-4" aria-hidden="true" />Elimina
                        </button>
                    </template>
                </div>
            </div>
        </template>

        <div class="py-6 max-w-5xl mx-auto sm:px-6 space-y-6">
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Nome</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100">{{ fondo.name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Codice</dt>
                        <dd>{{ fondo.code || '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Stato</dt>
                        <dd>{{ fondo.virtual ? 'Virtuale' : (fondo.attivo ? 'Attivo' : 'Non attivo') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Saldo</dt>
                        <dd class="text-lg font-semibold" :class="Number(saldo) >= 0 ? 'text-green-600' : 'text-red-600'">{{ formatAmount(saldo) }}</dd>
                    </div>
                    <div v-if="fondo.description" class="sm:col-span-2 lg:col-span-4">
                        <dt class="text-sm text-gray-500 dark:text-gray-400">Descrizione</dt>
                        <dd class="mt-1 text-gray-700 dark:text-gray-300">{{ fondo.description }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Movimenti</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Data</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Conto</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Voce</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Descrizione</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase">Importo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr v-for="e in (movimenti.data || [])" :key="e.id">
                            <td class="px-4 py-2">{{ e.date ? new Date(e.date).toLocaleDateString('it-IT') : '' }}</td>
                            <td class="px-4 py-2">{{ e.conto?.name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ e.rendiconto_label || (e.rendiconto_code ?? '') }}</td>
                            <td class="px-4 py-2">{{ e.description || '—' }}</td>
                            <td class="px-4 py-2 text-right" :class="Number(e.amount) >= 0 ? 'text-green-600' : 'text-red-600'">{{ formatAmount(e.amount) }}</td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="!(movimenti.data || [])?.length" class="px-4 py-8 text-center text-gray-500">
                    {{ fondo.virtual ? 'Nessun movimento senza fondo.' : 'Nessun movimento etichettato con questo fondo.' }}
                </p>
                <div v-if="movimenti.prev_page_url || movimenti.next_page_url" class="px-4 py-2 border-t flex justify-between">
                    <Link v-if="movimenti.prev_page_url" :href="movimenti.prev_page_url" class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 hover:underline"><ArrowLeftIcon class="size-4" aria-hidden="true" />Indietro</Link>
                    <span v-else></span>
                    <Link v-if="movimenti.next_page_url" :href="movimenti.next_page_url" class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 hover:underline">Avanti<ArrowRightIcon class="size-4" aria-hidden="true" /></Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
