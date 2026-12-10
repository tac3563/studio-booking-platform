<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans, transChoice } from 'laravel-vue-i18n';
import CancelSessionDialog from '@/components/studios/CancelSessionDialog.vue';
import { dashboard } from '@/routes';
import { index } from '@/routes/studios/sessions';
import { edit as settings } from '@/routes/studios/settings';
import type { CurrentStudio, StudioSessionDay } from '@/types';

defineProps<{
    days: StudioSessionDay[];
    weeksAhead: number;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: settings(studio.slug) },
        { title: trans('Upcoming classes'), href: index(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans(':name upcoming classes', { name: studio.name })" />

    <div class="studios-sessions-index p-4 md:p-6">
        <h1 class="heading-lg">{{ trans('Upcoming classes') }}</h1>
        <p class="mt-1 copy-md text-muted-foreground">
            {{
                transChoice(
                    'Every class in the next :count week, with who has booked.|Every class in the next :count weeks, with who has booked.',
                    weeksAhead,
                    { count: String(weeksAhead) },
                )
            }}
        </p>

        <p v-if="days.length === 0" class="mt-8 copy-sm text-muted-foreground">
            {{
                trans(
                    'No upcoming classes. Add a weekly class to fill the timetable.',
                )
            }}
        </p>

        <div v-else class="mt-8 flex max-w-3xl flex-col gap-8">
            <section
                v-for="day in days"
                :key="day.date"
                :aria-labelledby="`sessions-day-${day.date}`"
            >
                <h2 :id="`sessions-day-${day.date}`" class="heading-sm">
                    {{ day.label }}
                </h2>
                <ul class="mt-3 flex flex-col gap-3">
                    <li
                        v-for="session in day.sessions"
                        :key="session.id"
                        class="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-xl border border-border bg-card px-4 py-3"
                        :class="{ 'opacity-60': session.cancelled }"
                    >
                        <p class="w-14 heading-xs tabular-nums">
                            {{ session.startsAt }}
                        </p>
                        <div class="min-w-0 flex-1 basis-40">
                            <h3
                                class="heading-xs"
                                :class="{ 'line-through': session.cancelled }"
                            >
                                {{ session.classTypeName }}
                            </h3>
                            <p
                                v-if="session.instructorName"
                                class="copy-sm text-muted-foreground"
                            >
                                {{
                                    trans('with :name', {
                                        name: session.instructorName,
                                    })
                                }}
                            </p>
                        </div>
                        <p
                            v-if="session.cancelled"
                            class="copy-sm font-bold text-destructive"
                        >
                            {{ trans('Cancelled') }}
                        </p>
                        <template v-else>
                            <p class="copy-sm font-bold tabular-nums">
                                {{
                                    trans(':taken of :capacity booked', {
                                        taken: String(session.placesTaken),
                                        capacity: String(session.capacity),
                                    })
                                }}
                            </p>
                            <p
                                v-if="session.waiting > 0"
                                class="copy-sm text-muted-foreground tabular-nums"
                            >
                                {{
                                    transChoice(
                                        ':count waiting|:count waiting',
                                        session.waiting,
                                        { count: String(session.waiting) },
                                    )
                                }}
                            </p>
                            <CancelSessionDialog
                                v-if="!session.started"
                                :studio-slug="studio.slug"
                                :session="session"
                                :day-label="day.label"
                            />
                        </template>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
