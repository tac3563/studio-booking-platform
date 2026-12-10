<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { create } from '@/routes/studios';
import { index as bookings } from '@/routes/studios/bookings';
import { index as credits } from '@/routes/studios/credits';
import { index as members } from '@/routes/studios/members';
import { edit as settings } from '@/routes/studios/settings';
import { show as timetable } from '@/routes/timetable';
import type { StudioSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

defineProps<{
    studios: StudioSummary[];
}>();
</script>

<template>
    <Head :title="trans('Dashboard')" />

    <div class="dashboard flex flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="heading-lg">{{ trans('Your studios') }}</h1>
                <p class="mt-1 copy-md text-muted-foreground">
                    {{ trans('Studios you run, teach at or belong to.') }}
                </p>
            </div>
            <Button as-child class="h-11 rounded-lg px-5 font-bold">
                <Link :href="create()">
                    <Plus />
                    {{ trans('Create a studio') }}
                </Link>
            </Button>
        </div>

        <div
            v-if="studios.length === 0"
            class="rounded-xl border border-dashed border-border-strong bg-card p-8 text-center"
        >
            <h2 class="heading-sm">{{ trans('No studios yet') }}</h2>
            <p class="mt-1 copy-sm text-muted-foreground">
                {{
                    trans(
                        'Create one to set up your timetable, or ask a studio to invite you.',
                    )
                }}
            </p>
        </div>

        <ul v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <li
                v-for="studio in studios"
                :key="studio.id"
                class="flex flex-col gap-4 rounded-xl border border-border bg-card p-5"
            >
                <div class="flex items-start justify-between gap-3">
                    <h2 class="heading-sm">{{ studio.name }}</h2>
                    <span
                        class="shrink-0 rounded-full bg-accent px-3 py-1 copy-xs font-bold text-accent-foreground"
                    >
                        {{ studio.roleLabel }}
                    </span>
                </div>
                <nav
                    :aria-label="trans(':name links', { name: studio.name })"
                    class="mt-auto flex flex-wrap gap-2"
                >
                    <Button as-child variant="outline" size="sm">
                        <Link :href="timetable(studio.slug)">{{
                            trans('Timetable')
                        }}</Link>
                    </Button>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="bookings(studio.slug)">{{
                            trans('Bookings')
                        }}</Link>
                    </Button>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="credits(studio.slug)">{{
                            trans('Credits')
                        }}</Link>
                    </Button>
                    <Button
                        v-if="studio.role === 'owner'"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="settings(studio.slug)">{{
                            trans('Settings')
                        }}</Link>
                    </Button>
                    <Button
                        v-if="studio.role === 'owner'"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="members(studio.slug)">{{
                            trans('Members')
                        }}</Link>
                    </Button>
                </nav>
            </li>
        </ul>
    </div>
</template>
