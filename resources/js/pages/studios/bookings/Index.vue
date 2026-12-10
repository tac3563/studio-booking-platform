<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans, transChoice } from 'laravel-vue-i18n';
import CancelBookingDialog from '@/components/studios/CancelBookingDialog.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { index } from '@/routes/studios/bookings';
import { show as publicTimetable } from '@/routes/timetable';
import type { CurrentStudio, UpcomingBooking } from '@/types';

defineProps<{
    bookings: UpcomingBooking[];
    cancellationWindowHours: number;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: publicTimetable(studio.slug) },
        { title: trans('Your bookings'), href: index(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans('Your bookings at :name', { name: studio.name })" />

    <div class="studios-bookings-index p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="heading-lg">{{ trans('Your bookings') }}</h1>
                <p class="mt-1 copy-md text-muted-foreground">
                    {{
                        transChoice(
                            'Cancel at least :count hour before a class to get your credit back.|Cancel at least :count hours before a class to get your credit back.',
                            cancellationWindowHours,
                            { count: String(cancellationWindowHours) },
                        )
                    }}
                </p>
            </div>
            <Button as-child variant="outline">
                <Link :href="publicTimetable(studio.slug)">{{
                    trans('Book a class')
                }}</Link>
            </Button>
        </div>

        <p
            v-if="bookings.length === 0"
            class="mt-8 copy-sm text-muted-foreground"
        >
            {{ trans('No upcoming bookings.') }}
        </p>

        <ul v-else class="mt-8 flex max-w-2xl flex-col gap-3">
            <li
                v-for="booking in bookings"
                :key="booking.id"
                class="flex flex-wrap items-center gap-x-5 gap-y-3 rounded-xl border border-border bg-card px-4 py-4"
            >
                <div class="min-w-0 flex-1 basis-48">
                    <h2 class="heading-xs">{{ booking.classTypeName }}</h2>
                    <p class="copy-sm text-muted-foreground">
                        {{ booking.date }} · {{ booking.startsAt }}
                        <template v-if="booking.instructorName">
                            ·
                            {{
                                trans('with :name', {
                                    name: booking.instructorName,
                                })
                            }}
                        </template>
                    </p>
                    <p class="copy-xs text-muted-foreground">
                        {{
                            booking.refundable
                                ? trans('Free to cancel until :time', {
                                      time: booking.refundDeadline,
                                  })
                                : trans('Inside the cancellation window')
                        }}
                    </p>
                </div>
                <CancelBookingDialog
                    :studio-slug="studio.slug"
                    :booking="booking"
                />
            </li>
        </ul>
    </div>
</template>
