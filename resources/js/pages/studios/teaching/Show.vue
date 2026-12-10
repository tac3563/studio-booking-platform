<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans, transChoice } from 'laravel-vue-i18n';
import AttendanceToggle from '@/components/studios/AttendanceToggle.vue';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/studios/teaching';
import { show as publicTimetable } from '@/routes/timetable';
import type { CurrentStudio, RegisterBooking, RegisterSession } from '@/types';

const props = defineProps<{
    session: RegisterSession;
    bookings: RegisterBooking[];
    opensMinutesBefore: number;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: publicTimetable(studio.slug) },
        { title: trans('Your classes'), href: index(studio.slug) },
        {
            title: props.session.classTypeName,
            href: show({ studio: studio.slug, session: props.session.id }),
        },
    ],
});
</script>

<template>
    <Head
        :title="
            trans('Register: :class, :day', {
                class: session.classTypeName,
                day: session.day,
            })
        "
    />

    <div class="studios-teaching-show p-4 md:p-6">
        <h1 class="heading-lg">{{ session.classTypeName }}</h1>
        <p class="mt-1 copy-md text-muted-foreground">
            {{
                trans(':day at :time', {
                    day: session.day,
                    time: session.startsAt,
                })
            }}
            <template v-if="session.instructorName">
                ·
                {{ trans('with :name', { name: session.instructorName }) }}
            </template>
        </p>

        <p
            v-if="session.cancelled"
            class="mt-6 copy-sm font-bold text-destructive"
        >
            {{ trans('This class was cancelled.') }}
        </p>

        <section
            v-else
            class="mt-8 max-w-2xl"
            aria-labelledby="register-heading"
        >
            <h2 id="register-heading" class="heading-sm">
                {{ trans('Register') }}
            </h2>
            <p class="mt-1 copy-sm text-muted-foreground tabular-nums">
                {{
                    trans(':taken of :capacity booked', {
                        taken: String(bookings.length),
                        capacity: String(session.capacity),
                    })
                }}
            </p>

            <p
                v-if="!session.registerOpen && bookings.length > 0"
                class="mt-1 copy-sm text-muted-foreground"
            >
                {{
                    transChoice(
                        'You can check people in from :count minute before the class.|You can check people in from :count minutes before the class.',
                        opensMinutesBefore,
                        { count: String(opensMinutesBefore) },
                    )
                }}
            </p>

            <p
                v-if="bookings.length === 0"
                class="mt-4 copy-sm text-muted-foreground"
            >
                {{ trans('Nobody has booked yet.') }}
            </p>

            <ul
                v-else
                class="mt-3 divide-y divide-border rounded-xl border border-border bg-card"
            >
                <li
                    v-for="booking in bookings"
                    :key="booking.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                >
                    <p class="copy-sm font-bold">{{ booking.name }}</p>
                    <AttendanceToggle
                        v-if="session.registerOpen"
                        :studio-slug="studio.slug"
                        :session-id="session.id"
                        :booking="booking"
                    />
                    <p v-else class="copy-xs text-muted-foreground">
                        {{ trans('Booked') }}
                    </p>
                </li>
            </ul>
        </section>
    </div>
</template>
