<script setup>
import { computed, ref, watch } from 'vue';
import { CheckIcon } from '@heroicons/vue/24/outline';
import { Head, useForm } from '@inertiajs/vue3';
import MinimalLayout from '@/Layouts/MinimalLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const MESSAGES = {
    it: {
        titleForm: 'Domanda di ammissione',
        titleSubmitted: 'Domanda inviata',
        titleInvalid: 'Link non valido',
        invalidText: 'Questo link non è valido, è scaduto o è già stato utilizzato. Se hai bisogno di presentare domanda di ammissione, contatta la segreteria.',
        submittedText: 'La tua domanda di ammissione è stata inviata. La segreteria la esaminerà e ti contatterà.',
        heading: 'Domanda di ammissione come socio',
        intro: 'Compila i campi qui sotto. I campi contrassegnati con * sono obbligatori.',
        memberType: 'Tipologia *',
        select: 'Seleziona',
        cognome: 'Cognome *',
        nome: 'Nome *',
        email: 'Email *',
        codiceFiscale: 'Codice fiscale',
        dataNascita: 'Data di nascita',
        indirizzo: 'Indirizzo',
        telefono: 'Telefono',
        note: 'Note',
        privacyTitle: 'Informativa sulla privacy',
        privacyAria: 'Testo informativa privacy',
        privacyFallback: 'I dati forniti saranno trattati dal titolare secondo la normativa sulla privacy (GDPR) esclusivamente per la gestione della domanda di ammissione.',
        privacyAccept: "Ho letto e accetto l'informativa sulla privacy (GDPR) *",
        submit: 'Invia domanda',
        langLabel: 'Lingua',
    },
    en: {
        titleForm: 'Membership application',
        titleSubmitted: 'Application sent',
        titleInvalid: 'Invalid link',
        invalidText: 'This link is not valid, has expired or has already been used. If you need to apply for membership, please contact the secretariat.',
        submittedText: 'Your membership application has been sent. The secretariat will review it and get back to you.',
        heading: 'Membership application',
        intro: 'Please fill in the fields below. Fields marked with * are required.',
        memberType: 'Membership type *',
        select: 'Select',
        cognome: 'Last name *',
        nome: 'First name *',
        email: 'Email *',
        codiceFiscale: 'Italian tax code (codice fiscale)',
        dataNascita: 'Date of birth',
        indirizzo: 'Address',
        telefono: 'Phone',
        note: 'Notes',
        privacyTitle: 'Privacy notice',
        privacyAria: 'Privacy notice text',
        privacyFallback: 'The data you provide will be processed by the data controller in accordance with privacy law (GDPR) solely for the purpose of handling your membership application.',
        privacyAccept: 'I have read and accept the privacy notice (GDPR) *',
        submit: 'Send application',
        langLabel: 'Language',
    },
};

const LANG_STORAGE_KEY = 'admission_form_lang';

function initialLang() {
    if (typeof window === 'undefined') return 'it';
    const fromQuery = new URLSearchParams(window.location.search).get('lang');
    if (fromQuery && MESSAGES[fromQuery]) return fromQuery;
    try {
        const stored = window.localStorage.getItem(LANG_STORAGE_KEY);
        if (stored && MESSAGES[stored]) return stored;
    } catch (e) {
        // localStorage non disponibile
    }
    const browser = (window.navigator?.language || '').toLowerCase();
    return browser && !browser.startsWith('it') ? 'en' : 'it';
}

const lang = ref(initialLang());
const t = (key) => MESSAGES[lang.value][key] ?? MESSAGES.it[key] ?? key;

watch(lang, (value) => {
    try {
        window.localStorage.setItem(LANG_STORAGE_KEY, value);
    } catch (e) {
        // localStorage non disponibile
    }
    document.documentElement.lang = value;
}, { immediate: true });

const props = defineProps({
    token: String,
    email: { type: String, default: '' },
    emailLocked: { type: Boolean, default: true },
    memberTypes: { type: Array, default: () => [] },
    appName: { type: String, default: '' },
    invalid: { type: Boolean, default: false },
    submitted: { type: Boolean, default: false },
    privacy_informativa: { type: String, default: '' },
});

const pageTitle = computed(() =>
    props.submitted ? t('titleSubmitted') : props.invalid ? t('titleInvalid') : t('titleForm'),
);

const privacyText = computed(() => {
    const text = (props.privacy_informativa || '').trim();
    return text || t('privacyFallback');
});

const privacyIsHtml = computed(() => (props.privacy_informativa || '').trim().length > 0);

const form = useForm({
    member_type_id: '',
    nome: '',
    cognome: '',
    email: props.email,
    codice_fiscale: '',
    data_nascita: '',
    indirizzo: '',
    telefono: '',
    note: '',
    privacy_accepted: false,
});

const submit = () => {
    form.transform((data) => ({ ...data, lang: lang.value }))
        .post(route('members.admission-request.store', { token: props.token }));
};
</script>

<template>
    <MinimalLayout :app-name="appName" :title="pageTitle">
        <Head :title="pageTitle" />
        <div class="max-w-xl mx-auto">
            <div class="flex justify-end mb-4">
                <div
                    class="inline-flex rounded-md border border-gray-300 dark:border-gray-600 overflow-hidden text-sm"
                    role="group"
                    :aria-label="t('langLabel')"
                >
                    <button
                        v-for="code in ['it', 'en']"
                        :key="code"
                        type="button"
                        :lang="code"
                        :aria-pressed="lang === code"
                        class="px-3 py-1 font-medium uppercase transition-colors"
                        :class="lang === code
                            ? 'bg-indigo-600 text-white'
                            : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'"
                        @click="lang = code"
                    >
                        {{ code === 'it' ? 'Italiano' : 'English' }}
                    </button>
                </div>
            </div>
            <div v-if="invalid" class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 text-center">
                <p class="text-gray-700 dark:text-gray-300">
                    {{ t('invalidText') }}
                </p>
            </div>

            <div v-else-if="submitted" class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 text-center">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-green-100 dark:bg-green-900/40 text-green-600 dark:text-green-400 mb-4">
                    <CheckIcon class="size-6" aria-hidden="true" />
                </div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-2">{{ t('titleSubmitted') }}</h2>
                <p class="text-gray-600 dark:text-gray-400">
                    {{ t('submittedText') }}
                </p>
            </div>

            <form
                v-else
                @submit.prevent="submit"
                class="space-y-4 bg-white dark:bg-gray-800 shadow rounded-lg p-6"
            >
                <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-4">{{ t('heading') }}</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">{{ t('intro') }}</p>

                <div>
                    <InputLabel for="member_type_id" :value="t('memberType')" />
                    <select
                        id="member_type_id"
                        v-model="form.member_type_id"
                        required
                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm"
                    >
                        <option value="">{{ t('select') }}</option>
                        <option v-for="t in memberTypes" :key="t.id" :value="t.id">{{ t.display_name || t.name }}</option>
                    </select>
                    <InputError class="mt-1" :message="form.errors.member_type_id" />
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel for="cognome" :value="t('cognome')" />
                        <TextInput id="cognome" v-model="form.cognome" class="mt-1 block w-full" required />
                        <InputError class="mt-1" :message="form.errors.cognome" />
                    </div>
                    <div>
                        <InputLabel for="nome" :value="t('nome')" />
                        <TextInput id="nome" v-model="form.nome" class="mt-1 block w-full" required />
                        <InputError class="mt-1" :message="form.errors.nome" />
                    </div>
                </div>
                <div>
                    <InputLabel for="email" :value="t('email')" />
                    <TextInput
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="mt-1 block w-full"
                        :class="emailLocked ? 'bg-gray-100 dark:bg-gray-700' : ''"
                        required
                        :readonly="emailLocked"
                    />
                    <InputError class="mt-1" :message="form.errors.email" />
                </div>
                <div>
                    <InputLabel for="codice_fiscale" :value="t('codiceFiscale')" />
                    <TextInput id="codice_fiscale" v-model="form.codice_fiscale" class="mt-1 block w-full" maxlength="64" />
                    <InputError class="mt-1" :message="form.errors.codice_fiscale" />
                </div>
                <div>
                    <InputLabel for="data_nascita" :value="t('dataNascita')" />
                    <TextInput id="data_nascita" v-model="form.data_nascita" type="date" class="mt-1 block w-full" />
                    <InputError class="mt-1" :message="form.errors.data_nascita" />
                </div>
                <div>
                    <InputLabel for="indirizzo" :value="t('indirizzo')" />
                    <TextInput id="indirizzo" v-model="form.indirizzo" class="mt-1 block w-full" />
                    <InputError class="mt-1" :message="form.errors.indirizzo" />
                </div>
                <div>
                    <InputLabel for="telefono" :value="t('telefono')" />
                    <TextInput id="telefono" v-model="form.telefono" class="mt-1 block w-full" />
                    <InputError class="mt-1" :message="form.errors.telefono" />
                </div>
                <div>
                    <InputLabel for="note" :value="t('note')" />
                    <textarea
                        id="note"
                        v-model="form.note"
                        rows="3"
                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm"
                    ></textarea>
                    <InputError class="mt-1" :message="form.errors.note" />
                </div>
                <div>
                    <InputLabel :value="t('privacyTitle')" />
                    <div
                        class="mt-1 p-4 rounded-md border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-sm text-gray-700 dark:text-gray-300 max-h-[200px] overflow-y-auto"
                        role="document"
                        :aria-label="t('privacyAria')"
                    >
                        <div v-if="privacyIsHtml" class="prose prose-sm dark:prose-invert max-w-none" v-html="privacyText" />
                        <span v-else class="whitespace-pre-wrap">{{ privacyText }}</span>
                    </div>
                    <label class="mt-3 flex items-start gap-3 cursor-pointer">
                        <input
                            v-model="form.privacy_accepted"
                            type="checkbox"
                            class="mt-1 rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500 dark:bg-gray-700"
                        />
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ t('privacyAccept') }}</span>
                    </label>
                    <InputError class="mt-1" :message="form.errors.privacy_accepted" />
                </div>
                <div>
                    <PrimaryButton type="submit" :disabled="form.processing">
                        <CheckIcon class="size-4 me-2" aria-hidden="true" />
                        {{ t('submit') }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </MinimalLayout>
</template>
