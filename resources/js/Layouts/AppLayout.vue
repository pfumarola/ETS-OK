<script setup>
import { ref, onMounted, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    HomeIcon,
    UserGroupIcon,
    BookOpenIcon,
    UserCircleIcon,
    TicketIcon,
    ClipboardDocumentListIcon,
    CreditCardIcon,
    DocumentTextIcon,
    EnvelopeIcon,
    BanknotesIcon,
    CalendarDaysIcon,
    BuildingOffice2Icon,
    CubeIcon,
    FolderIcon,
    Cog6ToothIcon,
    ChartBarIcon,
    Bars3Icon,
    ChevronDownIcon,
    ChevronRightIcon,
    XMarkIcon,
    CheckCircleIcon,
    KeyIcon,
    ArrowRightOnRectangleIcon,
    UsersIcon,
    PaperAirplaneIcon,
} from '@heroicons/vue/24/outline';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import Banner from '@/Components/Banner.vue';
import Dropdown from '@/Components/Dropdown.vue';
import ThemeTriStateButton from '@/Components/ThemeTriStateButton.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import FlashToast from '@/Components/FlashToast.vue';

defineProps({
    title: String,
});

const page = usePage();
const showingNavigationDropdown = ref(false);

const flash = ref(null);

const openSections = ref({
    soci: false,
    cassa: false,
    documenti: false,
    organiVotazioni: false,
    patrimonio: false,
    contabilita: false,
    team: false,
});

function sectionForRoute(name) {
    if (!name) return null;
    if (name.startsWith('members.') || name.startsWith('libro-soci.') || name.startsWith('member-types.')) return 'soci';
    if (name.startsWith('incassi.') || name.startsWith('incassi-generici.') || name.startsWith('quote-sociali.') || name.startsWith('donazioni.') || name.startsWith('receipts.') || name.startsWith('spese.') || name.startsWith('expense-refunds.')) return 'cassa';
    if (name.startsWith('documents.') || name.startsWith('verbali.') || name.startsWith('templates.') || name.startsWith('email-templates.') || name.startsWith('receipt-templates.') || name.startsWith('mail.') || name.startsWith('convocazioni.')) return 'documenti';
    if (name.startsWith('organi.') || name.startsWith('elezioni.')) return 'organiVotazioni';
    if (name.startsWith('events.') || name.startsWith('properties.') || name.startsWith('items.') || name.startsWith('locations.') || name.startsWith('warehouses.')) return 'patrimonio';
    if (name.startsWith('conti.') || name.startsWith('fondi.') || name.startsWith('prima-nota.') || name === 'reports.accounting' || name === 'reports.rendiconto-cassa') return 'contabilita';
    if (name.startsWith('teams.')) return 'team';
    if (name === 'profile.show' || name.startsWith('api-tokens.')) return 'utente';
    return null;
}

function ensureSectionOpen() {
    const key = sectionForRoute(route().current());
    if (key) openSections.value[key] = true;
}

onMounted(ensureSectionOpen);
watch(() => page.url, ensureSectionOpen);

watch(
    () => page.props.flash,
    (value) => {
        if (value && value.message) {
            flash.value = {
                message: value.message,
                type: value.type || 'info',
            };
        } else {
            flash.value = null;
        }
    },
    { immediate: true },
);

function toggleSection(key) {
    openSections.value[key] = !openSections.value[key];
}

const switchToTeam = (team) => {
    router.put(route('current-team.update'), {
        team_id: team.id,
    }, {
        preserveState: false,
    });
};

const logout = () => {
    if (confirm('Sei sicuro di voler uscire?')) {
        router.post(route('logout'));
    }
};
</script>

<template>
    <div>
        <Head :title="title" />

        <Banner />

        <!-- Toast flash -->
        <div v-if="flash?.message" class="fixed top-4 right-4 z-50 px-4 sm:px-6 lg:px-8 flex flex-col gap-2">
            <FlashToast :message="flash.message" :type="flash.type" :timeout="8000" @close="flash = null" />
        </div>

        <div class="h-screen bg-gray-100 dark:bg-gray-900 flex flex-col sm:flex-row overflow-hidden">
            <!-- Mobile: top bar (logo, hamburger, user) -->
            <div class="flex sm:hidden items-center justify-between h-16 px-4 bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700">
                <Link :href="route('dashboard')" class="shrink-0">
                    <img v-if="$page.props.logo_url" :src="$page.props.logo_url" alt="Logo" class="block h-9 w-auto max-w-[180px] object-contain object-left" />
                    <ApplicationMark v-else class="block h-9 w-auto" />
                </Link>
                <div class="flex items-center gap-2">
                    <Dropdown v-if="$page.props.jetstream.hasTeamFeatures" align="right" width="60">
                        <template #trigger>
                            <button type="button" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-500 dark:text-gray-400 border border-transparent">
                                {{ $page.props.auth.user.current_team.name }}
                                <ChevronDownIcon class="ms-2 -me-0.5 size-4" aria-hidden="true" />
                            </button>
                        </template>
                        <template #content>
                            <div class="w-60">
                                <div class="block px-4 py-2 text-xs text-gray-400">Gestisci team</div>
                                <DropdownLink :href="route('teams.show', $page.props.auth.user.current_team)">Impostazioni team</DropdownLink>
                                <DropdownLink v-if="$page.props.jetstream.canCreateTeams" :href="route('teams.create')">Crea nuovo team</DropdownLink>
                                <template v-if="$page.props.auth.user.all_teams.length > 1">
                                    <div class="border-t border-gray-200 dark:border-gray-600" />
                                    <div class="block px-4 py-2 text-xs text-gray-400">Cambia team</div>
                                    <template v-for="team in $page.props.auth.user.all_teams" :key="team.id">
                                        <form @submit.prevent="switchToTeam(team)">
                                            <DropdownLink as="button">
                                                <div class="flex items-center gap-2">
                                                    <CheckCircleIcon v-if="team.id == $page.props.auth.user.current_team_id" class="size-5 text-green-400 shrink-0" aria-hidden="true" />
                                                    <div>{{ team.name }}</div>
                                                </div>
                                            </DropdownLink>
                                        </form>
                                    </template>
                                </template>
                            </div>
                        </template>
                    </Dropdown>
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button v-if="$page.props.jetstream.managesProfilePhotos" class="flex text-sm border-2 border-transparent rounded-full focus:outline-none focus:border-gray-300 transition">
                                <img class="size-8 rounded-full object-cover" :src="$page.props.auth.user.profile_photo_url" :alt="$page.props.auth.user.name">
                            </button>
                            <button v-else type="button" class="inline-flex items-center px-3 py-2 text-sm font-medium rounded-md text-gray-500 dark:text-gray-400">
                                {{ $page.props.auth.user.name }}
                                <ChevronDownIcon class="ms-2 -me-0.5 size-4" aria-hidden="true" />
                            </button>
                        </template>
                        <template #content>
                            <div class="block px-4 py-2 text-xs text-gray-400">Gestisci account</div>
                            <DropdownLink :href="route('profile.show')">
                                <UserCircleIcon class="size-4 me-2 shrink-0" aria-hidden="true" />
                                Profilo
                            </DropdownLink>
                            <DropdownLink v-if="$page.props.jetstream.hasApiFeatures" :href="route('api-tokens.index')">
                                <KeyIcon class="size-4 me-2 shrink-0" aria-hidden="true" />
                                Token API
                            </DropdownLink>
                            <div class="border-t border-gray-200 dark:border-gray-600" />
                            <form @submit.prevent="logout">
                                <DropdownLink as="button">
                                    <ArrowRightOnRectangleIcon class="size-4 me-2 shrink-0" aria-hidden="true" />
                                    Esci
                                </DropdownLink>
                            </form>
                        </template>
                    </Dropdown>
                    <button type="button" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900" @click="showingNavigationDropdown = ! showingNavigationDropdown">
                        <Bars3Icon v-if="!showingNavigationDropdown" class="size-6" aria-hidden="true" />
                        <XMarkIcon v-else class="size-6" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <!-- Mobile: responsive navigation menu (sovrapposto al contenuto) -->
            <div :class="{'block': showingNavigationDropdown, 'hidden': ! showingNavigationDropdown}" class="sm:hidden fixed inset-0 top-16 z-40 overflow-y-auto border-b border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800">
                <div class="pt-2 pb-3 space-y-1 px-4">
                    <ResponsiveNavLink :href="route('dashboard')" :active="route().current('dashboard')">
                        <HomeIcon class="size-5 shrink-0" aria-hidden="true" />
                        Dashboard
                    </ResponsiveNavLink>
                    <ResponsiveNavLink v-if="$page.props.authMember" :href="route('members.show', $page.props.authMember.id)" :active="route().current('members.show')">
                        <UserCircleIcon class="size-5 shrink-0" aria-hidden="true" />
                        La mia tessera
                    </ResponsiveNavLink>
                    <template v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria')">
                        <div class="pt-2">
                            <button type="button" class="block w-full inline-flex items-center gap-2 ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 dark:text-gray-400" @click="toggleSection('soci')">
                                <UserGroupIcon class="size-5 shrink-0" aria-hidden="true" />
                                <span class="flex-1">Soci</span>
                                <ChevronDownIcon v-if="openSections.soci" class="size-4 shrink-0" aria-hidden="true" />
                                <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                            </button>
                            <div v-show="openSections.soci" class="space-y-0.5 ps-6 border-l-4 border-transparent">
                                <ResponsiveNavLink :href="route('members.index')" :active="route().current('members.*')">
                                    <UserGroupIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Soci
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('libro-soci.index')" :active="route().current('libro-soci.*')">
                                    <BookOpenIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Libro soci
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('member-types.index')" :active="route().current('member-types.*')">
                                    <UserCircleIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Tipologie socio
                                </ResponsiveNavLink>
                            </div>
                        </div>
                        <div v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria')" class="pt-2">
                            <button type="button" class="block w-full inline-flex items-center gap-2 ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 dark:text-gray-400" @click="toggleSection('documenti')">
                                <FolderIcon class="size-5 shrink-0" aria-hidden="true" />
                                <span class="flex-1">Documenti e verbali</span>
                                <ChevronDownIcon v-if="openSections.documenti" class="size-4 shrink-0" aria-hidden="true" />
                                <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                            </button>
                            <div v-show="openSections.documenti" class="space-y-0.5 ps-6">
                                <ResponsiveNavLink :href="route('documents.index')" :active="route().current('documents.*')">
                                    <FolderIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Documenti
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('verbali.index')" :active="route().current('verbali.*')">
                                    <ClipboardDocumentListIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Verbali
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('templates.index')" :active="route().current('templates.*')">
                                    <DocumentTextIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Template
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('convocazioni.index')" :active="route().current('convocazioni.*')">
                                    <EnvelopeIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Convocazioni
                                </ResponsiveNavLink>
                                <ResponsiveNavLink v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria')" :href="route('mail.compose')" :active="route().current('mail.*')">
                                    <PaperAirplaneIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Invio email
                                </ResponsiveNavLink>
                                <ResponsiveNavLink v-if="$page.props.userRoles?.includes('admin')" :href="route('email-templates.index')" :active="route().current('email-templates.*')">
                                    <EnvelopeIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Template email
                                </ResponsiveNavLink>
                                <ResponsiveNavLink v-if="$page.props.userRoles?.includes('admin')" :href="route('receipt-templates.index')" :active="route().current('receipt-templates.*')">
                                    <DocumentTextIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Template ricevute
                                </ResponsiveNavLink>
                            </div>
                        </div>
                        <ResponsiveNavLink v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria')" :href="route('file.index')" :active="route().current('file.*')" class="pt-2">
                            <FolderIcon class="size-5 shrink-0" aria-hidden="true" />
                            File
                        </ResponsiveNavLink>
                        <div v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria')" class="pt-2">
                            <button type="button" class="block w-full inline-flex items-center gap-2 ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 dark:text-gray-400" @click="toggleSection('organiVotazioni')">
                                <UserGroupIcon class="size-5 shrink-0" aria-hidden="true" />
                                <span class="flex-1">Organi e votazioni</span>
                                <ChevronDownIcon v-if="openSections.organiVotazioni" class="size-4 shrink-0" aria-hidden="true" />
                                <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                            </button>
                            <div v-show="openSections.organiVotazioni" class="space-y-0.5 ps-6">
                                <ResponsiveNavLink :href="route('organi.index')" :active="route().current('organi.*')">
                                    <UserGroupIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Organi
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('elezioni.index')" :active="route().current('elezioni.*')">
                                    <ClipboardDocumentListIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Elezioni
                                </ResponsiveNavLink>
                            </div>
                        </div>
                        <div v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria') || $page.props.userRoles?.includes('contabile')" class="pt-2">
                            <button type="button" class="block w-full inline-flex items-center gap-2 ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 dark:text-gray-400" @click="toggleSection('patrimonio')">
                                <BuildingOffice2Icon class="size-5 shrink-0" aria-hidden="true" />
                                <span class="flex-1">Patrimonio e attività</span>
                                <ChevronDownIcon v-if="openSections.patrimonio" class="size-4 shrink-0" aria-hidden="true" />
                                <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                            </button>
                            <div v-show="openSections.patrimonio" class="space-y-0.5 ps-6">
                                <ResponsiveNavLink :href="route('events.index')" :active="route().current('events.*')">
                                    <CalendarDaysIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Eventi
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('properties.index')" :active="route().current('properties.*')">
                                    <BuildingOffice2Icon class="size-4 shrink-0" aria-hidden="true" />
                                    Immobili
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('locations.index')" :active="route().current('locations.*')">
                                    <BuildingOffice2Icon class="size-4 shrink-0" aria-hidden="true" />
                                    Sedi
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('warehouses.index')" :active="route().current('warehouses.*')">
                                    <CubeIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Magazzino
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('items.index')" :active="route().current('items.*')">
                                    <CubeIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Articoli
                                </ResponsiveNavLink>
                            </div>
                        </div>
                    </template>
                    <!-- Cassa: visibile a staff e socio (socio vede solo "I miei rimborsi") -->
                    <div v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria') || $page.props.userRoles?.includes('contabile') || $page.props.userRoles?.includes('socio')" class="pt-2">
                            <button type="button" class="block w-full inline-flex items-center gap-2 ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 dark:text-gray-400" @click="toggleSection('cassa')">
                                <CreditCardIcon class="size-5 shrink-0" aria-hidden="true" />
                                <span class="flex-1">Cassa</span>
                                <ChevronDownIcon v-if="openSections.cassa" class="size-4 shrink-0" aria-hidden="true" />
                                <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                            </button>
                            <div v-show="openSections.cassa" class="space-y-0.5 ps-6">
                                <template v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria') || $page.props.userRoles?.includes('contabile')">
                                    <ResponsiveNavLink :href="route('quote-sociali.index')" :active="route().current('quote-sociali.*')">
                                        <CreditCardIcon class="size-4 shrink-0" aria-hidden="true" />
                                        Quote sociali
                                    </ResponsiveNavLink>
                                    <ResponsiveNavLink :href="route('donazioni.index')" :active="route().current('donazioni.*')">
                                        <CreditCardIcon class="size-4 shrink-0" aria-hidden="true" />
                                        Erogazioni liberali
                                    </ResponsiveNavLink>
                                    <ResponsiveNavLink :href="route('incassi-generici.index')" :active="route().current('incassi-generici.*') || (route().current('incassi.create') && $page.props.preselectedType === 'altro')">
                                        <CreditCardIcon class="size-4 shrink-0" aria-hidden="true" />
                                        Incasso generico
                                    </ResponsiveNavLink>
                                    <ResponsiveNavLink :href="route('receipts.index')" :active="route().current('receipts.*')">
                                        <DocumentTextIcon class="size-4 shrink-0" aria-hidden="true" />
                                        Ricevute
                                    </ResponsiveNavLink>
                                    <ResponsiveNavLink :href="route('spese.index')" :active="route().current('spese.*')">
                                        <BanknotesIcon class="size-4 shrink-0" aria-hidden="true" />
                                        Spese
                                    </ResponsiveNavLink>
                                </template>
                                <ResponsiveNavLink :href="route('expense-refunds.index')" :active="route().current('expense-refunds.*')">
                                    <BanknotesIcon class="size-4 shrink-0" aria-hidden="true" />
                                    {{ $page.props.userRoles?.includes('socio') && !$page.props.userRoles?.includes('admin') && !$page.props.userRoles?.includes('segreteria') && !$page.props.userRoles?.includes('contabile') ? 'I miei rimborsi' : 'Rimborsi' }}
                                </ResponsiveNavLink>
                            </div>
                    </div>
                    <div v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('contabile')" class="pt-2">
                            <button type="button" class="block w-full inline-flex items-center gap-2 ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 dark:text-gray-400" @click="toggleSection('contabilita')">
                                <ChartBarIcon class="size-5 shrink-0" aria-hidden="true" />
                                <span class="flex-1">Contabilità</span>
                                <ChevronDownIcon v-if="openSections.contabilita" class="size-4 shrink-0" aria-hidden="true" />
                                <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                            </button>
                            <div v-show="openSections.contabilita" class="space-y-0.5 ps-6">
                                <ResponsiveNavLink :href="route('conti.index')" :active="route().current('conti.*')">
                                    <BanknotesIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Conti tesoreria
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('fondi.index')" :active="route().current('fondi.*')">
                                    <FolderIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Fondi
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('prima-nota.index')" :active="route().current('prima-nota.*')">
                                    <DocumentTextIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Prima nota
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('reports.accounting')" :active="route().current('reports.accounting')">
                                    <ChartBarIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Report contabilità
                                </ResponsiveNavLink>
                                <ResponsiveNavLink :href="route('reports.rendiconto-cassa')" :active="route().current('reports.rendiconto-cassa')">
                                    <ChartBarIcon class="size-4 shrink-0" aria-hidden="true" />
                                    Rendiconto per cassa
                                </ResponsiveNavLink>
                            </div>
                    </div>
                    <ResponsiveNavLink v-if="$page.props.userRoles?.includes('admin')" :href="route('users.index')" :active="route().current('users.*')">
                            <UsersIcon class="size-5 shrink-0" aria-hidden="true" />
                            Utenti
                    </ResponsiveNavLink>
                    <ResponsiveNavLink v-if="$page.props.userRoles?.includes('admin')" :href="route('settings.index')" :active="route().current('settings.*')">
                        <Cog6ToothIcon class="size-5 shrink-0" aria-hidden="true" />
                        Impostazioni
                    </ResponsiveNavLink>
                </div>
            </div>

            <!-- Desktop: sidebar verticale -->
            <aside class="hidden sm:flex sm:flex-col sm:w-64 sm:shrink-0 sm:h-screen bg-white dark:bg-gray-800 border-b sm:border-b-0 sm:border-r border-gray-100 dark:border-gray-700">
                <div class="flex flex-col h-full min-h-0">
                    <div class="shrink-0 flex items-center h-16 px-4 border-b border-gray-100 dark:border-gray-700">
                        <Link :href="route('dashboard')" class="shrink-0 min-w-0">
                            <img v-if="$page.props.logo_url" :src="$page.props.logo_url" alt="Logo" class="block h-9 w-auto max-w-[140px] object-contain object-left" />
                            <ApplicationMark v-else class="block h-9 w-auto" />
                        </Link>
                    </div>
                    <nav class="flex-1 overflow-y-auto py-4 px-3">
                        <div class="mt-1 space-y-1">
                            <NavLink :href="route('dashboard')" :active="route().current('dashboard')">
                                <HomeIcon class="size-5 shrink-0" aria-hidden="true" />
                                Dashboard
                            </NavLink>
                            <NavLink v-if="$page.props.authMember" :href="route('members.show', $page.props.authMember.id)" :active="route().current('members.show')">
                                <UserCircleIcon class="size-5 shrink-0" aria-hidden="true" />
                                La mia tessera
                            </NavLink>
                            <template v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria')">
                                <!-- Soci -->
                                <div class="mt-2">
                                    <button type="button" class="block w-full flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-md border-l-4 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50" @click="toggleSection('soci')">
                                        <UserGroupIcon class="size-5 shrink-0" aria-hidden="true" />
                                        <span class="flex-1 text-start">Soci</span>
                                        <ChevronDownIcon v-if="openSections.soci" class="size-4 shrink-0" aria-hidden="true" />
                                        <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                                    </button>
                                    <div v-show="openSections.soci" class="space-y-0.5 pl-4 ml-1 border-l border-gray-200 dark:border-gray-600">
                                        <NavLink :href="route('members.index')" :active="route().current('members.*')">
                                            <UserGroupIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Soci
                                        </NavLink>
                                        <NavLink :href="route('libro-soci.index')" :active="route().current('libro-soci.*')">
                                            <BookOpenIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Libro soci
                                        </NavLink>
                                        <NavLink :href="route('member-types.index')" :active="route().current('member-types.*')">
                                            <UserCircleIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Tipologie socio
                                        </NavLink>
                                    </div>
                                </div>
                                <!-- Documenti e verbali -->
                                <div v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria')" class="mt-2">
                                    <button type="button" class="block w-full flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-md border-l-4 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50" @click="toggleSection('documenti')">
                                        <FolderIcon class="size-5 shrink-0" aria-hidden="true" />
                                        <span class="flex-1 text-start">Documenti e verbali</span>
                                        <ChevronDownIcon v-if="openSections.documenti" class="size-4 shrink-0" aria-hidden="true" />
                                        <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                                    </button>
                                    <div v-show="openSections.documenti" class="space-y-0.5 pl-4 ml-1 border-l border-gray-200 dark:border-gray-600">
                                        <NavLink :href="route('documents.index')" :active="route().current('documents.*')">
                                            <FolderIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Documenti
                                        </NavLink>
                                        <NavLink :href="route('verbali.index')" :active="route().current('verbali.*')">
                                            <ClipboardDocumentListIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Verbali
                                        </NavLink>
                                        <NavLink :href="route('templates.index')" :active="route().current('templates.*')">
                                            <DocumentTextIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Template
                                        </NavLink>
                                        <NavLink :href="route('convocazioni.index')" :active="route().current('convocazioni.*')">
                                            <EnvelopeIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Convocazioni
                                        </NavLink>
                                        <NavLink v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria')" :href="route('mail.compose')" :active="route().current('mail.*')">
                                            <PaperAirplaneIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Invio email
                                        </NavLink>
                                        <NavLink v-if="$page.props.userRoles?.includes('admin')" :href="route('email-templates.index')" :active="route().current('email-templates.*')">
                                            <EnvelopeIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Template email
                                        </NavLink>
                                        <NavLink v-if="$page.props.userRoles?.includes('admin')" :href="route('receipt-templates.index')" :active="route().current('receipt-templates.*')">
                                            <DocumentTextIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Template ricevute
                                        </NavLink>
                                    </div>
                                </div>
                                <!-- File (voce a sé stante) -->
                                <NavLink :href="route('file.index')" :active="route().current('file.*')" class="mt-2">
                                    <FolderIcon class="size-5 shrink-0" aria-hidden="true" />
                                    File
                                </NavLink>
                                <!-- Organi e votazioni -->
                                <div v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria')" class="mt-2">
                                    <button type="button" class="block w-full flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-md border-l-4 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50" @click="toggleSection('organiVotazioni')">
                                        <UserGroupIcon class="size-5 shrink-0" aria-hidden="true" />
                                        <span class="flex-1 text-start">Organi e votazioni</span>
                                        <ChevronDownIcon v-if="openSections.organiVotazioni" class="size-4 shrink-0" aria-hidden="true" />
                                        <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                                    </button>
                                    <div v-show="openSections.organiVotazioni" class="space-y-0.5 pl-4 ml-1 border-l border-gray-200 dark:border-gray-600">
                                        <NavLink :href="route('organi.index')" :active="route().current('organi.*')">
                                            <UserGroupIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Organi
                                        </NavLink>
                                        <NavLink :href="route('elezioni.index')" :active="route().current('elezioni.*')">
                                            <ClipboardDocumentListIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Elezioni
                                        </NavLink>
                                    </div>
                                </div>
                                <!-- Patrimonio e attività -->
                                <div v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria') || $page.props.userRoles?.includes('contabile')" class="mt-2">
                                    <button type="button" class="block w-full flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-md border-l-4 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50" @click="toggleSection('patrimonio')">
                                        <BuildingOffice2Icon class="size-5 shrink-0" aria-hidden="true" />
                                        <span class="flex-1 text-start">Patrimonio e attività</span>
                                        <ChevronDownIcon v-if="openSections.patrimonio" class="size-4 shrink-0" aria-hidden="true" />
                                        <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                                    </button>
                                    <div v-show="openSections.patrimonio" class="space-y-0.5 pl-4 ml-1 border-l border-gray-200 dark:border-gray-600">
                                        <NavLink :href="route('events.index')" :active="route().current('events.*')">
                                            <CalendarDaysIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Eventi
                                        </NavLink>
                                        <NavLink :href="route('properties.index')" :active="route().current('properties.*')">
                                            <BuildingOffice2Icon class="size-4 shrink-0" aria-hidden="true" />
                                            Immobili
                                        </NavLink>
                                        <NavLink :href="route('items.index')" :active="route().current('items.*')">
                                            <CubeIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Articoli
                                        </NavLink>
                                        <NavLink :href="route('locations.index')" :active="route().current('locations.*')">
                                            <BuildingOffice2Icon class="size-4 shrink-0" aria-hidden="true" />
                                            Sedi
                                        </NavLink>
                                        <NavLink :href="route('warehouses.index')" :active="route().current('warehouses.*')">
                                            <CubeIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Magazzino
                                        </NavLink>
                                    </div>
                                </div>
                                <!-- Cassa: visibile a staff e socio (socio vede solo "I miei rimborsi") -->
                                <div v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria') || $page.props.userRoles?.includes('contabile') || $page.props.userRoles?.includes('socio')" class="mt-2">
                                    <button type="button" class="block w-full flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-md border-l-4 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50" @click="toggleSection('cassa')">
                                        <CreditCardIcon class="size-5 shrink-0" aria-hidden="true" />
                                        <span class="flex-1 text-start">Cassa</span>
                                        <ChevronDownIcon v-if="openSections.cassa" class="size-4 shrink-0" aria-hidden="true" />
                                        <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                                    </button>
                                    <div v-show="openSections.cassa" class="space-y-0.5 pl-4 ml-1 border-l border-gray-200 dark:border-gray-600">
                                        <template v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('segreteria') || $page.props.userRoles?.includes('contabile')">
                                            <NavLink :href="route('quote-sociali.index')" :active="route().current('quote-sociali.*')">
                                                <CreditCardIcon class="size-4 shrink-0" aria-hidden="true" />
                                                Quote sociali
                                            </NavLink>
                                            <NavLink :href="route('donazioni.index')" :active="route().current('donazioni.*')">
                                                <CreditCardIcon class="size-4 shrink-0" aria-hidden="true" />
                                                Erogazioni liberali
                                            </NavLink>
                                            <NavLink :href="route('incassi-generici.index')" :active="route().current('incassi-generici.*') || (route().current('incassi.create') && $page.props.preselectedType === 'altro')">
                                                <CreditCardIcon class="size-4 shrink-0" aria-hidden="true" />
                                                Incasso generico
                                            </NavLink>
                                            <NavLink :href="route('receipts.index')" :active="route().current('receipts.*')">
                                                <DocumentTextIcon class="size-4 shrink-0" aria-hidden="true" />
                                                Ricevute
                                            </NavLink>
                                            <NavLink :href="route('spese.index')" :active="route().current('spese.*')">
                                                <BanknotesIcon class="size-4 shrink-0" aria-hidden="true" />
                                                Spese
                                            </NavLink>
                                        </template>
                                        <NavLink :href="route('expense-refunds.index')" :active="route().current('expense-refunds.*')">
                                            <BanknotesIcon class="size-4 shrink-0" aria-hidden="true" />
                                            {{ $page.props.userRoles?.includes('socio') && !$page.props.userRoles?.includes('admin') && !$page.props.userRoles?.includes('segreteria') && !$page.props.userRoles?.includes('contabile') ? 'I miei rimborsi' : 'Rimborsi' }}
                                        </NavLink>
                                    </div>
                                </div>
                                <!-- Contabilità -->
                                <div v-if="$page.props.userRoles?.includes('admin') || $page.props.userRoles?.includes('contabile')" class="mt-2">
                                    <button type="button" class="block w-full flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-md border-l-4 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50" @click="toggleSection('contabilita')">
                                        <ChartBarIcon class="size-5 shrink-0" aria-hidden="true" />
                                        <span class="flex-1 text-start">Contabilità</span>
                                        <ChevronDownIcon v-if="openSections.contabilita" class="size-4 shrink-0" aria-hidden="true" />
                                        <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                                    </button>
                                    <div v-show="openSections.contabilita" class="space-y-0.5 pl-4 ml-1 border-l border-gray-200 dark:border-gray-600">
                                        <NavLink :href="route('conti.index')" :active="route().current('conti.*')">
                                            <BanknotesIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Conti tesoreria
                                        </NavLink>
                                        <NavLink :href="route('fondi.index')" :active="route().current('fondi.*')">
                                            <FolderIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Fondi
                                        </NavLink>
                                        <NavLink :href="route('prima-nota.index')" :active="route().current('prima-nota.*')">
                                            <DocumentTextIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Prima nota
                                        </NavLink>
                                        <NavLink :href="route('reports.accounting')" :active="route().current('reports.accounting')">
                                            <ChartBarIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Report contabilità
                                        </NavLink>
                                        <NavLink :href="route('reports.rendiconto-cassa')" :active="route().current('reports.rendiconto-cassa')">
                                            <ChartBarIcon class="size-4 shrink-0" aria-hidden="true" />
                                            Rendiconto per cassa
                                        </NavLink>
                                    </div>
                                </div>
                                <NavLink v-if="$page.props.userRoles?.includes('admin')" :href="route('users.index')" :active="route().current('users.*')">
                                    <UsersIcon class="size-5 shrink-0" aria-hidden="true" />
                                    Utenti
                                </NavLink>
                                <NavLink v-if="$page.props.userRoles?.includes('admin')" :href="route('settings.index')" :active="route().current('settings.*')">
                                    <Cog6ToothIcon class="size-5 shrink-0" aria-hidden="true" />
                                    Impostazioni
                                </NavLink>
                            </template>
                            <!-- Team (stesso stile degli altri gruppi) -->
                            <div v-if="$page.props.jetstream.hasTeamFeatures" class="mt-2">
                                <button type="button" class="block w-full flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-md border-l-4 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50" @click="toggleSection('team')">
                                    <UserGroupIcon class="size-5 shrink-0" aria-hidden="true" />
                                    <span class="flex-1 text-start">{{ $page.props.auth.user.current_team?.name || 'Team' }}</span>
                                    <ChevronDownIcon v-if="openSections.team" class="size-4 shrink-0" aria-hidden="true" />
                                    <ChevronRightIcon v-else class="size-4 shrink-0" aria-hidden="true" />
                                </button>
                                <div v-show="openSections.team" class="space-y-0.5 pl-4 ml-1 border-l border-gray-200 dark:border-gray-600">
                                    <NavLink :href="route('teams.show', $page.props.auth.user.current_team)" :active="route().current('teams.show')">
                                        <Cog6ToothIcon class="size-4 shrink-0" aria-hidden="true" />
                                        Impostazioni team
                                    </NavLink>
                                    <NavLink v-if="$page.props.jetstream.canCreateTeams" :href="route('teams.create')" :active="route().current('teams.create')">
                                        <UserGroupIcon class="size-4 shrink-0" aria-hidden="true" />
                                        Crea nuovo team
                                    </NavLink>
                                    <template v-if="$page.props.auth.user.all_teams?.length > 1">
                                        <div class="pt-1 mt-1 border-t border-gray-200 dark:border-gray-600">
                                            <div class="px-3 py-1 text-xs text-gray-400">Cambia team</div>
                                            <form v-for="team in $page.props.auth.user.all_teams" :key="team.id" @submit.prevent="switchToTeam(team)" class="block">
                                                <button type="submit" class="block w-full flex items-center gap-2 px-3 py-2 text-sm font-medium rounded-md border-l-4 border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 focus:outline-none transition duration-150 ease-in-out">
                                                    <CheckCircleIcon v-if="team.id == $page.props.auth.user.current_team_id" class="size-4 shrink-0 text-green-500" aria-hidden="true" />
                                                    <span class="flex-1 text-start">{{ team.name }}</span>
                                                </button>
                                            </form>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </nav>
                    
                    <!-- Azioni utente e theme toggle sul fondo -->
                    <div class="shrink-0 py-2 px-3 border-t border-gray-100 dark:border-gray-700">
                        <div class="flex items-center gap-2">
                            <!-- Profilo -->
                            <Link 
                                :href="route('profile.show')" 
                                class="flex items-center justify-center w-8 h-8 text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/50 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition duration-150 ease-in-out"
                                :class="{ 'text-indigo-600 dark:text-indigo-400': route().current('profile.show') }"
                                title="Profilo"
                            >
                                <UserCircleIcon class="size-5" aria-hidden="true" />
                            </Link>
                            
                            <!-- Token API -->
                            <Link 
                                v-if="$page.props.jetstream.hasApiFeatures"
                                :href="route('api-tokens.index')" 
                                class="flex items-center justify-center w-8 h-8 text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/50 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition duration-150 ease-in-out"
                                :class="{ 'text-indigo-600 dark:text-indigo-400': route().current('api-tokens.*') }"
                                title="Token API"
                            >
                                <KeyIcon class="size-5" aria-hidden="true" />
                            </Link>
                            
                            <!-- Logout -->
                            <button 
                                type="button"
                                @click="logout"
                                class="flex items-center justify-center w-8 h-8 text-gray-400 hover:text-red-600 dark:text-gray-500 dark:hover:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-700/50 rounded-md focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition duration-150 ease-in-out"
                                title="Esci"
                            >
                                <ArrowRightOnRectangleIcon class="size-5" aria-hidden="true" />
                            </button>
                            
                            <!-- Separatore -->
                            <div class="w-px h-6 bg-gray-200 dark:bg-gray-600 mx-1"></div>
                            
                            <!-- Theme toggle -->
                            <ThemeTriStateButton />
                        </div>
                        <p class="mt-2 text-xs text-gray-400 dark:text-gray-500 truncate" title="Versione">
                            v{{ $page.props.appVersion || '0.0.0' }}
                        </p>
                    </div>
                </div>
            </aside>

            <!-- Area contenuto (header + main) -->
            <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
                <div class="flex-1 overflow-y-auto">
                    <header v-if="$slots.header" class="bg-white dark:bg-gray-800 shadow">
                        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                            <slot name="header" />
                        </div>
                    </header>
                    <main class="flex-1">
                        <slot />
                    </main>
                </div>
            </div>
        </div>
    </div>
</template>
