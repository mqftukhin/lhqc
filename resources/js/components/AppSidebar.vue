
<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import SidebarResizeHandle from '@/components/SidebarResizeHandle.vue';

import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';

import type { NavItem } from '@/types';

const page = usePage();

const role = computed(() => {
    return (page.props.auth as { user?: { role?: string } } | undefined)
        ?.user?.role ?? null;
});

const dashboardUrl = '/';

const allNavItems: NavItem[] = [
    {
        title: 'DASHBOARD',
        href: '/',
    },
    {
        title: 'MONITORING HARIAN',
        href: '/monitoring-harian',
    },
    {
        title: 'BPBWIP (WORK IN PROCESS)',
        href: '/bpbwip',
    },
    {
        title: 'INPUT QC FINAL',
        href: '/input',
    },
    {
        title: 'BPBFG (FINISH GOOD)',
        href: '/bpbfg',
    },
    {
        title: 'BPBR (REPAIR)',
        href: '/bpbr',
    },
    {
        title: 'DPPS (NG TOTAL)',
        href: '/dpps',
    },
    {
        title: 'QC LINE DPPS (NG TOTAL)',
        href: '/input-dpps-additional',
    },
    {
        title: 'BPBAR (AFTER REPAIR)',
        href: '/after-repair',
    },
    {
        title: 'QC RECORD',
        href: '/qc-record',
    },
    {
        title: 'DPPS RECORD',
        href: '/report-after-repair',
    },
    {
        title: 'KARTU STOCK',
        href: '/kartu-stok',
    },
    {
        title: 'MASTER PART',
        href: '/master-part',
    },
    {
        title: 'MASTER OP',
        href: '/master-op',
    },
    // Hanya admin: role lain memakai daftar filter di bawah.
    {
        title: 'PENGATURAN AKUN',
        href: '/pengaturan-akun',
    },
];

const mainNavItems = computed<NavItem[]>(() => {
    if (role.value === 'admin') {
        return allNavItems;
    }

    // Filter berdasarkan alamat halaman (href), bukan judul menu,
    // supaya mengganti nama menu tidak menghilangkan menu untuk role lain.
    if (role.value === 'operator') {
        return allNavItems.filter((item) =>
            [
                '/',                       // DASHBOARD
                '/monitoring-harian',      // MONITORING HARIAN
                '/input',                  // INPUT
                '/bpbfg',                  // BPBFG
                '/bpbr',                   // BPBR
                '/dpps',                   // DPPS
                '/input-dpps-additional',  // QC LINE DPPS
            ].includes(String(item.href)),
        );
    }

    if (role.value === 'viewer') {
        return allNavItems.filter((item) =>
            [
                '/',              // DASHBOARD
                '/monitoring-harian', // MONITORING HARIAN
                '/bpbwip',        // BPBWIP
                '/after-repair',  // BPBAR
                '/dpps',          // DPPS
            ].includes(String(item.href)),
        );
    }

    return [];
});

</script>

<template>
    <Sidebar collapsible="offcanvas" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboardUrl">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <!-- Tetap bisa di-scroll, hanya scrollbar yang disembunyikan. -->
        <SidebarContent class="[scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>

        <SidebarResizeHandle />
    </Sidebar>
</template>
