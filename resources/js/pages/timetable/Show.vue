<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';
import JoinStudio from '@/components/timetable/JoinStudio.vue';
import TimetableFilters from '@/components/timetable/TimetableFilters.vue';
import TimetableSessionCard from '@/components/timetable/TimetableSessionCard.vue';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/timetable';
import type {
    PublicStudio,
    ScheduleOption,
    TimetableDay,
    TimetableFilters as Filters,
    TimetableWeek,
} from '@/types';

const props = defineProps<{
    studio: PublicStudio;
    week: TimetableWeek;
    days: TimetableDay[];
    filters: Filters;
    classTypes: ScheduleOption[];
    instructors: ScheduleOption[];
    isMember: boolean;
    credits: number | null;
}>();

function weekQuery(weekStart: string): Record<string, string> {
    const query: Record<string, string> = { week: weekStart };

    if (props.filters.classType !== null) {
        query.class_type = String(props.filters.classType);
    }

    if (props.filters.instructor !== null) {
        query.instructor = String(props.filters.instructor);
    }

    return query;
}
</script>

<template>
    <Head :title="trans(':name timetable', { name: studio.name })" />

    <section
        class="timetable-show py-section"
        aria-labelledby="timetable-heading"
    >
        <div class="container">
            <div class="row flex flex-wrap items-end justify-between gap-y-6">
                <div class="w-full column md:w-7/12">
                    <p class="copy-label text-primary">
                        {{ trans('Timetable') }}
                    </p>
                    <h1 id="timetable-heading" class="mt-2 heading-xl">
                        {{ studio.name }}
                    </h1>
                    <p class="mt-2 copy-md text-muted-foreground">
                        {{
                            trans('Times are in :timezone.', {
                                timezone: studio.timezone,
                            })
                        }}
                    </p>
                </div>
                <nav
                    class="w-full column md:w-auto"
                    :aria-label="trans('Choose a week')"
                >
                    <div class="flex items-center gap-3">
                        <Button as-child variant="outline" size="icon">
                            <Link
                                :href="
                                    show(studio.slug, {
                                        query: weekQuery(week.previous),
                                    })
                                "
                                :aria-label="trans('Previous week')"
                                preserve-scroll
                            >
                                <ChevronLeft />
                            </Link>
                        </Button>
                        <p
                            class="min-w-48 text-center copy-sm font-bold"
                            aria-live="polite"
                        >
                            {{
                                week.isCurrent ? trans('This week') : week.label
                            }}
                            <span
                                v-if="week.isCurrent"
                                class="block copy-xs font-normal text-muted-foreground"
                                >{{ week.label }}</span
                            >
                        </p>
                        <Button as-child variant="outline" size="icon">
                            <Link
                                :href="
                                    show(studio.slug, {
                                        query: weekQuery(week.next),
                                    })
                                "
                                :aria-label="trans('Next week')"
                                preserve-scroll
                            >
                                <ChevronRight />
                            </Link>
                        </Button>
                    </div>
                </nav>
            </div>

            <div class="row mt-8 flex flex-wrap">
                <div class="w-full column lg:w-8/12">
                    <JoinStudio
                        :studio-slug="studio.slug"
                        :studio-name="studio.name"
                        :is-member="isMember"
                        :credits="credits"
                    />
                </div>
            </div>

            <div class="row mt-6 flex flex-wrap">
                <div class="w-full column lg:w-8/12">
                    <TimetableFilters
                        :studio-slug="studio.slug"
                        :week-start="week.start"
                        :filters="filters"
                        :class-types="classTypes"
                        :instructors="instructors"
                    />
                </div>
            </div>

            <div class="row mt-10 flex flex-wrap gap-y-10">
                <section
                    v-for="day in days"
                    :key="day.date"
                    class="w-full column lg:w-8/12"
                    :aria-labelledby="`day-${day.date}`"
                >
                    <h2 :id="`day-${day.date}`" class="heading-sm">
                        {{ day.label }}
                    </h2>
                    <ul
                        v-if="day.sessions.length > 0"
                        class="mt-3 flex flex-col gap-3"
                    >
                        <li v-for="session in day.sessions" :key="session.id">
                            <TimetableSessionCard
                                :session="session"
                                :studio-slug="studio.slug"
                                :can-book="isMember"
                            />
                        </li>
                    </ul>
                    <p v-else class="mt-2 copy-sm text-muted-foreground">
                        {{ trans('No classes.') }}
                    </p>
                </section>
            </div>
        </div>
    </section>
</template>
