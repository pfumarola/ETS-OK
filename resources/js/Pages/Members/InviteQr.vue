<script setup>
import { ref } from 'vue';
import { ArrowDownTrayIcon, ArrowLeftIcon, CheckIcon, ClipboardDocumentIcon, PrinterIcon, QrCodeIcon } from '@heroicons/vue/24/outline';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    link: { type: String, required: true },
    qrSvg: { type: String, required: true },
    email: { type: String, default: null },
    lingua: { type: String, default: 'it' },
    expiresAt: { type: String, default: '' },
    appName: { type: String, default: '' },
});

const copied = ref(false);

async function copyLink() {
    try {
        await navigator.clipboard.writeText(props.link);
    } catch {
        const input = document.createElement('textarea');
        input.value = props.link;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        input.remove();
    }
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
}

function downloadSvg() {
    const blob = new Blob(['<?xml version="1.0" encoding="UTF-8"?>\n' + props.qrSvg], { type: 'image/svg+xml' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'invito-domanda-ammissione.svg';
    a.click();
    URL.revokeObjectURL(url);
}

function printQr() {
    window.print();
}
</script>

<template>
    <AppLayout title="QR code invito">
        <Head title="QR code invito - Domanda di ammissione" />
        <template #header>
            <div class="flex justify-between items-center print:hidden">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">QR code per domanda di ammissione</h2>
                <Link :href="route('members.index')" class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-300"><ArrowLeftIcon class="size-4" aria-hidden="true" />Torna ai soci</Link>
            </div>
        </template>

        <div class="py-6 max-w-xl mx-auto sm:px-6">
            <div class="qr-print-area bg-white dark:bg-gray-800 shadow rounded-lg p-6 text-center">
                <p class="hidden print:block text-lg font-semibold text-gray-900 mb-1">{{ appName }}</p>
                <p class="hidden print:block text-sm text-gray-700 mb-4">
                    {{ lingua === 'en' ? 'Scan to apply for membership' : 'Inquadra per presentare domanda di ammissione' }}
                </p>
                <div class="inline-block bg-white p-3 rounded-md" v-html="qrSvg" aria-label="QR code del link di invito" role="img"></div>
                <dl class="mt-4 text-sm text-gray-600 dark:text-gray-400 space-y-1">
                    <div v-if="email"><dt class="inline font-medium">Email:</dt> <dd class="inline">{{ email }}</dd></div>
                    <div><dt class="inline font-medium">Lingua del modulo:</dt> <dd class="inline">{{ lingua === 'en' ? 'Inglese' : 'Italiano' }}</dd></div>
                    <div><dt class="inline font-medium">Valido fino al:</dt> <dd class="inline">{{ expiresAt }}</dd></div>
                </dl>
                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400 print:hidden">
                    Il link è personale e a uso singolo: dopo che una persona ha inviato la domanda, il QR code non è più valido. Per un altro aspirante socio genera un nuovo invito.
                </p>
            </div>

            <div class="mt-4 bg-white dark:bg-gray-800 shadow rounded-lg p-4 print:hidden">
                <label for="invite-link" class="block font-medium text-sm text-gray-700 dark:text-gray-300">Link</label>
                <div class="mt-1 flex gap-2">
                    <input id="invite-link" :value="link" readonly class="flex-1 min-w-0 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm shadow-sm" @focus="$event.target.select()" />
                    <button type="button" class="inline-flex items-center gap-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md text-xs font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700" @click="copyLink">
                        <component :is="copied ? CheckIcon : ClipboardDocumentIcon" class="size-4" aria-hidden="true" />
                        {{ copied ? 'Copiato' : 'Copia' }}
                    </button>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-2 print:hidden">
                <button type="button" class="inline-flex items-center gap-1 px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700 dark:hover:bg-white" @click="printQr">
                    <PrinterIcon class="size-4" aria-hidden="true" />Stampa
                </button>
                <button type="button" class="inline-flex items-center gap-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest hover:bg-gray-50 dark:hover:bg-gray-700" @click="downloadSvg">
                    <ArrowDownTrayIcon class="size-4" aria-hidden="true" />Scarica SVG
                </button>
                <Link :href="route('members.invites.create')" class="inline-flex items-center gap-1 px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest hover:bg-gray-50 dark:hover:bg-gray-700">
                    <QrCodeIcon class="size-4" aria-hidden="true" />Nuovo invito
                </Link>
            </div>
        </div>
    </AppLayout>
</template>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    .qr-print-area,
    .qr-print-area * {
        visibility: visible;
    }
    .qr-print-area {
        position: absolute;
        inset: 0 auto auto 0;
        width: 100%;
        box-shadow: none;
    }
}
</style>
