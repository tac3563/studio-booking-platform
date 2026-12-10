<script setup lang="ts">
import type { Component } from 'vue';
import { CalendarDays, ClipboardCheck, Ticket } from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';

type Role = {
    id: string;
    icon: Component;
    title: string;
    summary: string;
    points: { id: string; text: string }[];
};

const roles: Role[] = [
    {
        id: 'owners',
        icon: CalendarDays,
        title: trans('Owners'),
        summary: trans('Run the timetable and see how the week is going.'),
        points: [
            {
                id: 'timetable',
                text: trans('Set up class types and a weekly timetable'),
            },
            { id: 'invite', text: trans('Invite instructors by email') },
            {
                id: 'dashboard',
                text: trans('See bookings, full classes and credit sales'),
            },
        ],
    },
    {
        id: 'instructors',
        icon: ClipboardCheck,
        title: trans('Instructors'),
        summary: trans('Everything for the class in front of you.'),
        points: [
            { id: 'today', text: trans("See today's classes at a glance") },
            {
                id: 'register',
                text: trans('Check people in and mark no-shows'),
            },
            { id: 'own', text: trans('Only ever see your own sessions') },
        ],
    },
    {
        id: 'members',
        icon: Ticket,
        title: trans('Members'),
        summary: trans('Book a class in a couple of taps.'),
        points: [
            { id: 'book', text: trans('Book with credits from a pack') },
            {
                id: 'cancel',
                text: trans('Cancel in time and get the credit back'),
            },
            {
                id: 'waitlist',
                text: trans('Join the waitlist and get booked automatically'),
            },
        ],
    },
];
</script>

<template>
    <section
        class="home-roles border-y border-border bg-card py-section"
        aria-labelledby="home-roles-heading"
    >
        <div class="container">
            <h2 id="home-roles-heading" class="max-w-measure heading-lg">
                {{ trans('One place for everyone in the studio') }}
            </h2>
            <div class="row mt-10 flex flex-wrap gap-y-column">
                <div
                    v-for="role in roles"
                    :key="role.id"
                    class="w-full column md:w-6/12 lg:w-4/12"
                >
                    <article
                        class="h-full rounded-xl border border-border bg-background p-6"
                    >
                        <span
                            class="flex size-11 items-center justify-center rounded-lg bg-accent text-accent-foreground"
                            aria-hidden="true"
                        >
                            <component :is="role.icon" class="size-5" />
                        </span>
                        <h3 class="mt-5 heading-sm">{{ role.title }}</h3>
                        <p class="mt-2 copy-md text-muted-foreground">
                            {{ role.summary }}
                        </p>
                        <ul class="mt-5 flex flex-col gap-3">
                            <li
                                v-for="point in role.points"
                                :key="point.id"
                                class="flex gap-3 copy-sm text-sage-700 dark:text-sage-300"
                            >
                                <span
                                    class="mt-2 size-1.5 shrink-0 rounded-full bg-primary"
                                    aria-hidden="true"
                                />
                                {{ point.text }}
                            </li>
                        </ul>
                    </article>
                </div>
            </div>
        </div>
    </section>
</template>
