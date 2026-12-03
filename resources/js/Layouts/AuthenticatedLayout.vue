<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import EvaluatorHeaderBar from '@/Components/EvaluatorHeaderBar.vue';
import { Link } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);
</script>

<template>
    <div>
        <EvaluatorHeaderBar />
        <div class="min-h-screen bg-gray-100">
            <nav
                class="border-b border-gray-100 bg-white"
            >
                <!-- Primary Navigation Menu -->
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 justify-between">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')">
                                    <ApplicationLogo
                                        class="block h-9 w-auto fill-current text-gray-800"
                                    />
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    Dashboard
                                </NavLink>
                                <NavLink v-if="$page.props.auth.user.role === 'mitra'" :href="route('businesses.index')" :active="route().current('businesses.*')">
                                    Cari peluang UMKM
                                </NavLink>
                                <NavLink v-if="$page.props.auth.user.role === 'umkm'" :href="route('business-profile.edit')" :active="route().current('business-profile.*')">
                                    Profil Usaha
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user?.role === 'umkm'"
                                    :href="route('umkm.inventory.index')"
                                    :active="route().current('umkm.inventory.*')"
                                >
                                    Persediaan
                                </NavLink>
                                <NavLink v-if="$page.props.auth.user?.role === 'umkm'" :href="route('umkm.products.index')" :active="route().current('umkm.products.*')">Produk</NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user?.role === 'umkm'"
                                    :href="route('umkm.offerings.index')"
                                    :active="route().current('umkm.offerings.*')"
                                >
                                    Solusi Digital
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user?.role === 'mitra'"
                                    :href="route('mitra.profile.edit')"
                                    :active="route().current('mitra.profile.*')"
                                >
                                    Profil Organisasi
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user?.role === 'mitra'"
                                    :href="route('mitra.offerings.index')"
                                    :active="route().current('mitra.offerings.*')"
                                >
                                    Solusi Digital
                                </NavLink>
                                <NavLink
                                    v-if="['umkm', 'mitra', 'admin'].includes($page.props.auth.user?.role)"
                                    :href="route('proposals.index')"
                                    :active="route().current('proposals.*')"
                                >
                                    Proposal Kolaborasi
                                </NavLink>
                                <NavLink
                                    v-if="['umkm', 'mitra', 'admin', 'pemda'].includes($page.props.auth.user?.role)"
                                    :href="route('collaborations.index')"
                                    :active="route().current('collaborations.*')"
                                >
                                    Kesepakatan
                                </NavLink>
                                <NavLink
                                    v-if="['umkm', 'mitra', 'admin', 'pemda'].includes($page.props.auth.user?.role)"
                                    :href="route('partnerships.index')"
                                    :active="route().current('partnerships.*')"
                                >
                                    Status Kemitraan
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user?.role === 'pemda'"
                                    :href="route('pemda.programs.index')"
                                    :active="route().current('pemda.programs.*')"
                                >
                                    Program &amp; Event
                                </NavLink>
                                <NavLink
                                    v-if="['umkm', 'mitra'].includes($page.props.auth.user?.role)"
                                    :href="route('programs.index')"
                                    :active="route().current('programs.*')"
                                >
                                    Program Pemerintah
                                </NavLink>
                                <NavLink
                                    v-if="['umkm', 'mitra'].includes($page.props.auth.user?.role)"
                                    :href="route('program-applications.index')"
                                    :active="route().current('program-applications.*')"
                                >
                                    Pendaftaran Program
                                </NavLink>
                                <NavLink
                                    v-if="['umkm', 'mitra'].includes($page.props.auth.user?.role)"
                                    :href="route('program-invitations.index')"
                                    :active="route().current('program-invitations.*')"
                                >
                                    Undangan VIP
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user?.role === 'admin'"
                                    :href="route('admin.supervision.index')"
                                    :active="route().current('admin.supervision.index')"
                                >
                                    Panel Supervisi
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user?.role === 'admin'"
                                    :href="route('admin.users.index')"
                                    :active="route().current('admin.users.index')"
                                >
                                    Manajemen Pengguna
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user?.role === 'admin'"
                                    :href="route('admin.audit_logs.index')"
                                    :active="route().current('admin.audit_logs.index')"
                                >
                                    Audit Trail
                                </NavLink>
                            </div>
                        </div>

                        <div class="hidden sm:ms-6 sm:flex sm:items-center">
                            <!-- Badge Role Pengguna -->
                            <span
                                v-if="$page.props.auth.user.role"
                                class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-700/10 uppercase tracking-wide me-1"
                            >
                                {{ $page.props.auth.user.role }}
                            </span>

                            <!-- Settings Dropdown -->
                            <div class="relative ms-3">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                            >
                                                {{ $page.props.auth.user.name }}

                                                <svg
                                                    class="-me-0.5 ms-2 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink
                                            :href="route('profile.edit')"
                                        >
                                            Profile
                                        </DropdownLink>
                                        <!-- Tombol Logout -->
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                            class="text-red-600 hover:text-red-700 font-medium"
                                        >
                                            Keluar (Log Out)
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <!-- Hamburger -->
                        <div class="-me-2 flex items-center sm:hidden">
                            <button
                                type="button"
                                aria-label="Menu navigasi"
                                :aria-expanded="showingNavigationDropdown"
                                @click="
                                    showingNavigationDropdown =
                                        !showingNavigationDropdown
                                "
                                class="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                            >
                                <svg
                                    class="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        :class="{
                                            hidden: showingNavigationDropdown,
                                            'inline-flex':
                                                !showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        :class="{
                                            hidden: !showingNavigationDropdown,
                                            'inline-flex':
                                                showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Responsive Navigation Menu -->
                <div
                    :class="{
                        block: showingNavigationDropdown,
                        hidden: !showingNavigationDropdown,
                    }"
                    class="sm:hidden"
                >
                    <div class="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            :href="route('dashboard')"
                            :active="route().current('dashboard')"
                        >
                            Dashboard
                        </ResponsiveNavLink>
                        <ResponsiveNavLink v-if="$page.props.auth.user.role === 'mitra'" :href="route('businesses.index')" :active="route().current('businesses.*')">
                            Cari peluang UMKM
                        </ResponsiveNavLink>
                        <ResponsiveNavLink v-if="$page.props.auth.user.role === 'umkm'" :href="route('business-profile.edit')" :active="route().current('business-profile.*')">
                            Profil Usaha
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="$page.props.auth.user?.role === 'umkm'"
                            :href="route('umkm.inventory.index')"
                            :active="route().current('umkm.inventory.*')"
                        >
                            Persediaan
                        </ResponsiveNavLink>
                        <ResponsiveNavLink v-if="$page.props.auth.user?.role === 'umkm'" :href="route('umkm.products.index')" :active="route().current('umkm.products.*')">Produk</ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="$page.props.auth.user?.role === 'umkm'"
                            :href="route('umkm.offerings.index')"
                            :active="route().current('umkm.offerings.*')"
                        >
                            Solusi Digital
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="$page.props.auth.user?.role === 'mitra'"
                            :href="route('mitra.profile.edit')"
                            :active="route().current('mitra.profile.*')"
                        >
                            Profil Organisasi
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="$page.props.auth.user?.role === 'mitra'"
                            :href="route('mitra.offerings.index')"
                            :active="route().current('mitra.offerings.*')"
                        >
                            Solusi Digital
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="['umkm', 'mitra', 'admin'].includes($page.props.auth.user?.role)"
                            :href="route('proposals.index')"
                            :active="route().current('proposals.*')"
                        >
                            Proposal Kolaborasi
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="['umkm', 'mitra', 'admin', 'pemda'].includes($page.props.auth.user?.role)"
                            :href="route('collaborations.index')"
                            :active="route().current('collaborations.*')"
                        >
                            Kesepakatan
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="['umkm', 'mitra', 'admin', 'pemda'].includes($page.props.auth.user?.role)"
                            :href="route('partnerships.index')"
                            :active="route().current('partnerships.*')"
                        >
                            Status Kemitraan
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="$page.props.auth.user?.role === 'pemda'"
                            :href="route('pemda.programs.index')"
                            :active="route().current('pemda.programs.*')"
                        >
                            Program &amp; Event
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="['umkm', 'mitra'].includes($page.props.auth.user?.role)"
                            :href="route('programs.index')"
                            :active="route().current('programs.*')"
                        >
                            Program Pemerintah
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="['umkm', 'mitra'].includes($page.props.auth.user?.role)"
                            :href="route('program-applications.index')"
                            :active="route().current('program-applications.*')"
                        >
                            Pendaftaran Program
                        </ResponsiveNavLink>
                        <ResponsiveNavLink
                            v-if="['umkm', 'mitra'].includes($page.props.auth.user?.role)"
                            :href="route('program-invitations.index')"
                            :active="route().current('program-invitations.*')"
                        >
                            Undangan VIP
                        </ResponsiveNavLink>
                    </div>

                    <!-- Responsive Settings Options -->
                    <div
                        class="border-t border-gray-200 pb-1 pt-4"
                    >
                        <div class="px-4">
                            <div
                                class="text-base font-medium text-gray-800"
                            >
                                {{ $page.props.auth.user.name }}
                            </div>
                            <div class="text-sm font-medium text-gray-500">
                                {{ $page.props.auth.user.email }}
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.edit')">
                                Profile
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                Log Out
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            <header
                class="bg-white shadow"
                v-if="$slots.header"
            >
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
