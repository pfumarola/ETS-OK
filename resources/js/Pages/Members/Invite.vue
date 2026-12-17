<script setup>
import { ArrowLeftIcon, EnvelopeIcon, QrCodeIcon } from '@heroicons/vue/24/outline';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const form = useForm({
    invio: 'email',
    email: '',
    lingua: 'it',
});
</script>

<template>
    <AppLayout title="Invia invito">
        <Head title="Invia invito - Domanda di ammissione" />
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Invia invito per domanda di ammissione</h2>
                <Link :href="route('members.index')" class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-300"><ArrowLeftIcon class="size-4" aria-hidden="true" />Annulla</Link>
            </div>
        </template>

        <div class="py-6 max-w-xl mx-auto sm:px-6">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                Il destinatario riceve un link personale e a uso singolo per compilare il modulo di domanda di ammissione come socio. Il link scade dopo 7 giorni. Puoi inviarlo per email oppure mostrarlo come QR code da far inquadrare con il telefono.
            </p>
            <form @submit.prevent="form.post(route('members.invites.store'))" class="space-y-4 bg-white dark:bg-gray-800 shadow rounded-lg p-6">
                <fieldset>
                    <legend class="block font-medium text-sm text-gray-700 dark:text-gray-300">Modalità</legend>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <label
                            class="flex items-center gap-2 rounded-md border px-3 py-2 text-sm cursor-pointer"
                            :class="form.invio === 'email' ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : 'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300'"
                        >
                            <input v-model="form.invio" type="radio" value="email" class="sr-only" />
                            <EnvelopeIcon class="size-5" aria-hidden="true" />
                            Invia per email
                        </label>
                        <label
                            class="flex items-center gap-2 rounded-md border px-3 py-2 text-sm cursor-pointer"
                            :class="form.invio === 'qr' ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300' : 'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300'"
                        >
                            <input v-model="form.invio" type="radio" value="qr" class="sr-only" />
                            <QrCodeIcon class="size-5" aria-hidden="true" />
                            Genera QR code
                        </label>
                    </div>
                    <InputError class="mt-1" :message="form.errors.invio" />
                </fieldset>
                <div>
                    <InputLabel for="email" :value="form.invio === 'qr' ? 'Email (facoltativa)' : 'Email *'" />
                    <TextInput
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="mt-1 block w-full"
                        placeholder="nome@esempio.it"
                        :required="form.invio === 'email'"
                        autofocus
                    />
                    <p v-if="form.invio === 'qr'" class="mt-1 text-xs text-gray-500 dark:text-gray-400">Se la indichi, il modulo la propone già compilata e non modificabile. Se la lasci vuota, la inserisce l'aspirante socio.</p>
                    <InputError class="mt-1" :message="form.errors.email" />
                </div>
                <div>
                    <InputLabel for="lingua" :value="form.invio === 'qr' ? 'Lingua del modulo' : 'Lingua dell\'email'" />
                    <select id="lingua" v-model="form.lingua" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm">
                        <option value="it">Italiano</option>
                        <option value="en">Inglese</option>
                    </select>
                    <p v-if="form.invio === 'email'" class="mt-1 text-xs text-gray-500 dark:text-gray-400">L'email usa il testo del template in questa lingua e il modulo si apre nella stessa lingua.</p>
                    <p v-else class="mt-1 text-xs text-gray-500 dark:text-gray-400">Il modulo si apre in questa lingua (l'aspirante socio può comunque cambiarla).</p>
                    <InputError class="mt-1" :message="form.errors.lingua" />
                </div>
                <div class="flex gap-2">
                    <PrimaryButton type="submit" :disabled="form.processing">
                        <template v-if="form.invio === 'qr'">
                            <QrCodeIcon class="size-4 me-2" aria-hidden="true" />
                            Genera QR code
                        </template>
                        <template v-else>
                            <EnvelopeIcon class="size-4 me-2" aria-hidden="true" />
                            Invia invito
                        </template>
                    </PrimaryButton>
                    <Link :href="route('members.index')" class="inline-flex items-center gap-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md font-medium text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest hover:bg-gray-50 dark:hover:bg-gray-700">
                        <ArrowLeftIcon class="size-4 me-1" aria-hidden="true" />Annulla
                    </Link>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
