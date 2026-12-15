<script setup>
import { PaperAirplaneIcon, ArrowLeftIcon } from '@heroicons/vue/24/outline';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import RichTextEditor from '@/Components/RichTextEditor.vue';
import { ref } from 'vue';

const props = defineProps({
    mailer: String,
    fromPreview: Object,
    /** post_max_size di PHP in byte (0 = illimitato). */
    postMaxBytes: { type: Number, default: 0 },
});

const form = useForm({
    to: '',
    cc: '',
    bcc: '',
    subject: '',
    body: '',
    is_html: false,
});

const htmlToggleKey = ref(0);

function escapeHtml(text) {
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

/** Testo semplice → HTML: paragrafi sulle righe vuote, a capo singoli come <br>. */
function textToHtml(text) {
    const normalized = (text || '').replace(/\r\n?/g, '\n').trim();
    if (normalized === '') return '';
    return normalized
        .split(/\n[ \t]*\n+/)
        .map((para) => `<p>${escapeHtml(para.trim()).replace(/\n/g, '<br>')}</p>`)
        .join('');
}

const BLOCK_TAGS = new Set(['P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'BLOCKQUOTE', 'PRE', 'UL', 'OL', 'TABLE', 'TR', 'HR']);

/** HTML → testo semplice estratto dal DOM (paragrafi separati da riga vuota, elenchi con trattino). */
function htmlToText(html) {
    const doc = new DOMParser().parseFromString(html || '', 'text/html');
    let out = '';
    const walk = (node) => {
        if (node.nodeType === Node.TEXT_NODE) {
            out += node.nodeValue.replace(/\s+/g, ' ');
            return;
        }
        if (node.nodeType !== Node.ELEMENT_NODE) return;
        const tag = node.tagName;
        if (tag === 'BR') {
            out += '\n';
            return;
        }
        if (tag === 'IMG' || tag === 'SCRIPT' || tag === 'STYLE') return;
        if (tag === 'LI') {
            out += '\n- ';
        } else if (BLOCK_TAGS.has(tag)) {
            out += '\n\n';
        } else if (tag === 'TD' || tag === 'TH') {
            out += '\t';
        }
        node.childNodes.forEach(walk);
        if (tag === 'A') {
            const href = node.getAttribute('href');
            if (href && href !== node.textContent.trim() && !href.startsWith('mailto:')) out += ` (${href})`;
        }
        if (BLOCK_TAGS.has(tag)) out += '\n\n';
    };
    doc.body.childNodes.forEach(walk);
    return out
        .split('\n')
        .map((line) => line.replace(/[ \t]+$/, '').replace(/^ +/, ''))
        .join('\n')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
}

function htmlHasImages(html) {
    return /<img\b/i.test(html || '');
}

function htmlHasFormatting(html) {
    return /<(strong|b|em|i|u|s|a|h[1-6]|ul|ol|table|blockquote|code|pre)\b|style="/i.test((html || '').replace(/<img\b[^>]*>/gi, ''));
}

/** L'editor vuoto restituisce "<p></p>": va considerato come messaggio mancante. */
function htmlIsEmpty(html) {
    if (htmlHasImages(html)) return false;
    const doc = new DOMParser().parseFromString(html || '', 'text/html');
    return doc.body.textContent.replace(/ /g, ' ').trim() === '';
}

function onHtmlToggle(checked) {
    if (checked === form.is_html) return;
    if (checked) {
        form.body = textToHtml(form.body);
        form.is_html = true;
        return;
    }
    const lost = [];
    if (htmlHasImages(form.body)) lost.push('le immagini');
    if (htmlHasFormatting(form.body)) lost.push('la formattazione');
    if (lost.length > 0 && !window.confirm(`Passando al testo semplice ${lost.join(' e ')} andranno persi. Continuare?`)) {
        // Annullato: ridisegna la checkbox per ripristinarla spuntata.
        htmlToggleKey.value++;
        return;
    }
    form.body = htmlIsEmpty(form.body) ? '' : htmlToText(form.body);
    form.is_html = false;
}

function formatMb(bytes) {
    return (bytes / 1048576).toFixed(1).replace('.', ',');
}

function submit() {
    form.clearErrors('body');
    if (form.is_html && htmlIsEmpty(form.body)) {
        form.setError('body', 'Il messaggio è obbligatorio.');
        return;
    }
    if (props.postMaxBytes > 0) {
        const payload = new Blob([JSON.stringify(form.data())]).size;
        if (payload > props.postMaxBytes * 0.98) {
            form.setError(
                'body',
                `Il messaggio pesa circa ${formatMb(payload)} MB, oltre il limite del server (${formatMb(props.postMaxBytes)} MB). Riduci o rimuovi alcune immagini.`,
            );
            return;
        }
    }
    form.post(route('mail.send'), { preserveScroll: true });
}

function fromLine() {
    const name = props.fromPreview?.name;
    const addr = props.fromPreview?.address;
    if (name && addr) {
        return `${name} <${addr}>`;
    }
    return addr || '—';
}
</script>

<template>
    <AppLayout title="Invio email">
        <Head title="Invio email" />
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Invio email</h2>
                <Link :href="route('documents.index')" class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:text-gray-300">
                    <ArrowLeftIcon class="size-4" aria-hidden="true" />Documenti
                </Link>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
                <div
                    v-if="mailer === 'log'"
                    class="rounded-lg border border-amber-200 bg-amber-50 dark:border-amber-900/50 dark:bg-amber-950/40 px-4 py-3 text-sm text-amber-900 dark:text-amber-100"
                    role="status"
                >
                    Il driver di posta è impostato su <strong>log</strong>: i messaggi non vengono inviati via SMTP ma registrati nei log dell’applicazione.
                </div>

                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Mittente (da configurazione):
                    <span class="font-medium text-gray-800 dark:text-gray-200">{{ fromLine() }}</span>
                </p>

                <form @submit.prevent="submit" class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden p-6 space-y-4">
                    <div>
                        <InputLabel for="mail_to" value="A *" />
                        <TextInput
                            id="mail_to"
                            v-model="form.to"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="uno@esempio.it, altro@esempio.it"
                            required
                            autocomplete="off"
                        />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Separare più indirizzi con virgola, punto e virgola o a capo.</p>
                        <InputError class="mt-1" :message="form.errors.to" />
                    </div>
                    <div>
                        <InputLabel for="mail_cc" value="CC" />
                        <TextInput
                            id="mail_cc"
                            v-model="form.cc"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="Opzionale"
                            autocomplete="off"
                        />
                        <InputError class="mt-1" :message="form.errors.cc" />
                    </div>
                    <div>
                        <InputLabel for="mail_bcc" value="BCC" />
                        <TextInput
                            id="mail_bcc"
                            v-model="form.bcc"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="Opzionale"
                            autocomplete="off"
                        />
                        <InputError class="mt-1" :message="form.errors.bcc" />
                    </div>
                    <div>
                        <InputLabel for="mail_subject" value="Oggetto *" />
                        <TextInput
                            id="mail_subject"
                            v-model="form.subject"
                            type="text"
                            class="mt-1 block w-full"
                            required
                            maxlength="255"
                            autocomplete="off"
                        />
                        <InputError class="mt-1" :message="form.errors.subject" />
                    </div>
                    <div>
                        <InputLabel for="mail_body" value="Messaggio *" />
                        <div v-if="form.is_html" class="mt-1">
                            <RichTextEditor
                                id="mail_body"
                                v-model="form.body"
                                placeholder="Scrivi il messaggio…"
                                min-height="280px"
                                :show-placeholders="false"
                                enable-images
                                enable-link
                            />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Immagini PNG, JPEG, GIF o WebP (anche incollate o trascinate): vengono ridimensionate e incorporate nell’email.
                            </p>
                        </div>
                        <textarea
                            v-else
                            id="mail_body"
                            v-model="form.body"
                            rows="14"
                            required
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:focus:border-indigo-600 dark:focus:ring-indigo-600 font-mono text-sm"
                            placeholder="Testo del messaggio"
                        />
                        <InputError class="mt-1" :message="form.errors.body" />
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <Checkbox :key="htmlToggleKey" :checked="form.is_html" @update:checked="onHtmlToggle" />
                        <span class="text-sm text-gray-700 dark:text-gray-300">Invia come HTML</span>
                    </label>

                    <div class="flex gap-2 pt-2">
                        <PrimaryButton type="submit" :disabled="form.processing">
                            <PaperAirplaneIcon class="size-4 me-2" aria-hidden="true" />
                            Invia
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
