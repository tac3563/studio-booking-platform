<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';
import { computed } from 'vue';
import EndScheduleDialog from '@/components/studios/EndScheduleDialog.vue';
import { Button } from '@/components/ui/button';
import { isoWeekdays, weekdayName } from '@/lib/weekdays';
import { dashboard } from '@/routes';
import { create, index } from '@/routes/studios/schedules';
import { edit as settings } from '@/routes/studios/settings';
import { show as publicTimetable } from '@/routes/timetable';
import type { ClassScheduleSummary, CurrentStudio } from '@/types';

const props = defineProps<{
    schedules: ClassScheduleSummary[];
    today: string;
    timezone: string;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

const days = computed(() =>
    isoWeekdays
        .map((weekday) => ({
            weekday,
            schedules: props.schedules.filter(
                (schedule) => schedule.weekday === weekday,
            ),
        }))
        .filter((day) => day.schedules.length > 0),
);

function scheduleLabel(schedule: ClassScheduleSummary): string {
    return trans(':class on :day at :time', {
        class: schedule.classTypeName,
        day: weekdayName(schedule.weekday),
        time: schedule.startsAt,
    });
}

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: settings(studio.slug) },
        { title: trans('Timetable'), href: index(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans(':name timetable', { name: studio.name })" />

    <div class="studios-schedules-index p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="heading-lg">{{ trans('Timetable') }}</h1>
                <p class="mt-1 copy-md text-muted-foreground">
                    {{
                        trans('Your weekly classes, in :timezone time.', {
                            timezone,
                        })
                    }}
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <Button
                    as-child
                    variant="outline"
                    class="h-11 rounded-lg px-5 font-bold"
                >
                    <Link :href="publicTimetable(studio.slug)">
                        {{ trans('View public timetable') }}
                    </Link>
                </Button>
                <Button as-child class="h-11 rounded-lg px-5 font-bold">
                    <Link :href="create(studio.slug)">
                        <Plus />
                        {{ trans('Add a weekly class') }}
                    </Link>
                </Button>
            </div>
        </div>

        <div
            v-if="days.length === 0"
            class="mt-8 rounded-xl border border-dashed border-border-strong bg-card p-8 text-center"
        >
            <h2 class="heading-sm">{{ trans('No classes yet') }}</h2>
            <p class="mt-1 copy-sm text-muted-foreground">
                {{ trans('Add one, like "Vinyasa, Tuesdays at 18:30".') }}
            </p>
        </div>

        <div v-else class="mt-8 flex flex-col gap-8">
            <section
                v-for="day in days"
                :key="day.weekday"
                :aria-labelledby="`weekday-${day.weekday}`"
            >
                <h2 :id="`weekday-${day.weekday}`" class="heading-sm">
                    {{ weekdayName(day.weekday) }}
                </h2>
                <ul
                    class="mt-3 divide-y divide-border rounded-xl border border-border bg-card"
                >
                    <li
                        v-for="schedule in day.schedules"
                        :key="schedule.id"
                        class="flex flex-wrap items-center justify-between gap-4 px-5 py-4"
                    >
                        <div class="flex items-baseline gap-4">
                            <p class="w-14 shrink-0 heading-xs tabular-nums">
                                {{ schedule.startsAt }}
                            </p>
                            <div>
                                <h3 class="heading-xs">
                                    {{ schedule.classTypeName }}
                                </h3>
                                <p class="copy-sm text-muted-foreground">
                                    {{
                                        schedule.instructorName ??
                                        trans('No instructor')
                                    }}
                                    ·
                                    <template v-if="schedule.endsOn">
                                        {{
                                            trans('Until :date', {
                                                date: schedule.endsOn,
                                            })
                                        }}
                                    </template>
                                    <template
                                        v-else-if="schedule.startsOn > today"
                                    >
                                        {{
                                            trans('From :date', {
                                                date: schedule.startsOn,
                                            })
                                        }}
                                    </template>
                                    <template v-else>
                                        {{ trans('Ongoing') }}
                                    </template>
                                </p>
                            </div>
                        </div>
                        <EndScheduleDialog
                            v-if="!schedule.endsOn"
                            :studio-slug="studio.slug"
                            :schedule="schedule"
                            :label="scheduleLabel(schedule)"
                            :today="today"
                        />
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
