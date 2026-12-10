<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans, transChoice } from 'laravel-vue-i18n';
import { dashboard } from '@/routes';
import { Button } from '@/components/ui/button';
import { index, show } from '@/routes/studios/teaching';
import { show as publicTimetable } from '@/routes/timetable';
import type { CurrentStudio, TeachingDay } from '@/types';

defineProps<{
    days: TeachingDay[];
    daysAhead: number;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: publicTimetable(studio.slug) },
        { title: trans('Your classes'), href: index(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans('Your classes at :name', { name: studio.name })" />

    <div class="studios-teaching-index p-4 md:p-6">
        <h1 class="heading-lg">{{ trans('Your classes') }}</h1>
        <p class="mt-1 copy-md text-muted-foreground">
            {{
                transChoice(
                    'The classes you teach today and over the next :count day.|The classes you teach today and over the next :count days.',
                    daysAhead,
                    { count: String(daysAhead) },
                )
            }}
        </p>

        <p v-if="days.length === 0" class="mt-8 copy-sm text-muted-foreground">
            {{ trans("You're not teaching any classes this week.") }}
        </p>

        <div v-else class="mt-8 flex max-w-3xl flex-col gap-8">
            <section
                v-for="day in days"
                :key="day.date"
                :aria-labelledby="`teaching-day-${day.date}`"
            >
                <h2 :id="`teaching-day-${day.date}`" class="heading-sm">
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
                        <h3
                            class="min-w-0 flex-1 basis-40 heading-xs"
                            :class="{ 'line-through': session.cancelled }"
                        >
                            {{ session.classTypeName }}
                        </h3>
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
                            <Button as-child variant="outline" size="sm">
                                <Link
                                    :href="
                                        show({
                                            studio: studio.slug,
                                            session: session.id,
                                        })
                                    "
                                    :aria-label="
                                        trans(
                                            'Register for :class on :day at :time',
                                            {
                                                class: session.classTypeName,
                                                day: day.label,
                                                time: session.startsAt,
                                            },
                                        )
                                    "
                                >
                                    {{ trans('Register') }}
                                </Link>
                            </Button>
                        </template>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
