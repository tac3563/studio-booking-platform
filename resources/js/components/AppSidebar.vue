<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    CalendarCheck,
    CalendarClock,
    CalendarDays,
    Coins,
    CreditCard,
    Dumbbell,
    FolderGit2,
    Gauge,
    LayoutGrid,
    Presentation,
    Settings,
    Users,
} from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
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
import { dashboard } from '@/routes';
import { index as studioBookings } from '@/routes/studios/bookings';
import { index as studioClassTypes } from '@/routes/studios/class-types';
import { index as studioCreditPacks } from '@/routes/studios/credit-packs';
import { index as studioCredits } from '@/routes/studios/credits';
import { index as studioMembers } from '@/routes/studios/members';
import { index as studioOverview } from '@/routes/studios/overview';
import { index as studioSchedules } from '@/routes/studios/schedules';
import { index as studioSessions } from '@/routes/studios/sessions';
import { edit as studioSettings } from '@/routes/studios/settings';
import { index as studioTeaching } from '@/routes/studios/teaching';
import type { NavItem } from '@/types';

const page = usePage();

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: trans('Dashboard'),
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    const studio = page.props.currentStudio;

    if (!studio) {
        return items;
    }

    items.push({
        title: trans('Your bookings'),
        href: studioBookings(studio.slug),
        icon: CalendarCheck,
    });

    items.push({
        title: trans('Your credits'),
        href: studioCredits(studio.slug),
        icon: Coins,
    });

    if (studio.role !== 'member') {
        items.push({
            title: trans('Your classes'),
            href: studioTeaching(studio.slug),
            icon: Presentation,
        });
    }

    if (studio.role !== 'owner') {
        return items;
    }

    return [
        ...items,
        {
            title: trans('Overview'),
            href: studioOverview(studio.slug),
            icon: Gauge,
        },
        {
            title: trans(':name settings', { name: studio.name }),
            href: studioSettings(studio.slug),
            icon: Settings,
        },
        {
            title: trans(':name members', { name: studio.name }),
            href: studioMembers(studio.slug),
            icon: Users,
        },
        {
            title: trans('Class types'),
            href: studioClassTypes(studio.slug),
            icon: Dumbbell,
        },
        {
            title: trans('Timetable'),
            href: studioSchedules(studio.slug),
            icon: CalendarDays,
        },
        {
            title: trans('Upcoming classes'),
            href: studioSessions(studio.slug),
            icon: CalendarClock,
        },
        {
            title: trans('Credit packs'),
            href: studioCreditPacks(studio.slug),
            icon: CreditCard,
        },
    ];
});

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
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
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
