
<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

import {
    ClipboardList,
    Factory,
    FileBarChart,
    LayoutGrid,
    ListChecks,
    Package,
    UserCog,
    Users,
} from '@lucide/vue';

import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';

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
        icon: LayoutGrid,
    },
    {
        title: 'BPBWIP',
        href: '/bpbwip',
        icon: ClipboardList,
    },
    {
        title: 'INPUT',
        href: '/input',
        icon: ClipboardList,
    },
    {
        title: 'BPBFG',
        href: '/bpbfg',
        icon: ListChecks,
    },
    {
        title: 'BPBR',
        href: '/bpbr',
        icon: ListChecks,
    },
    {
        title: 'DPPS',
        href: '/dpps',
        icon: ListChecks,
    },
    {
        title: 'QC LINE DPPS',
        href: '/input-dpps-additional',
        icon: ClipboardList,
    },
    {
        title: 'BPBAR',
        href: '/after-repair',
        icon: ClipboardList,
    },
    {
        title: 'QC RECORD',
        href: '/qc-record',
        icon: Package,
    },
    {
        title: 'DPPS RECORD',
        href: '/report-after-repair',
        icon: Package,
    },
    {
        title: 'KARTU STOK',
        href: '/kartu-stok',
        icon: Package,
    },
    {
        title: 'MASTER PART',
        href: '/master-part',
        icon: Factory,
    },
    {
        title: 'MASTER OP',
        href: '/master-op',
        icon: Users,
    },
    // Hanya admin: role lain memakai daftar filter di bawah.
    {
        title: 'PENGATURAN AKUN',
        href: '/pengaturan-akun',
        icon: UserCog,
    },
];

const mainNavItems = computed<NavItem[]>(() => {
    if (role.value === 'admin') {
        return allNavItems;
    }

    if (role.value === 'operator') {
    return allNavItems.filter((item) =>
        [
            'DASHBOARD',
            'INPUT',
            'BPBFG',
            'BPBR',
            'DPPS',
            'QC LINE DPPS',
        ].includes(item.title),
    );
}

    if (role.value === 'viewer') {
    return allNavItems.filter((item) =>
        [
            'DASHBOARD',
            'BPBWIP',
            'BPBAR',
            'DPPS',
        ].includes(item.title),
    );
}

    return [];
});

</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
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

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
