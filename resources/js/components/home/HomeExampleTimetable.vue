<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';

type ExampleSession = {
    id: string;
    time: string;
    duration: string;
    name: string;
    instructor: string;
    fillClass: string;
    barClass: string;
    status: string;
    statusClass: string;
    cardClass: string;
};

const sessions: ExampleSession[] = [
    {
        id: 'sunrise-vinyasa',
        time: '07:00',
        duration: trans(':minutes min', { minutes: '60' }),
        name: trans('Sunrise Vinyasa'),
        instructor: 'Maya Okafor',
        fillClass: 'w-8/12',
        barClass: 'bg-primary',
        status: trans("You're booked"),
        statusClass: 'text-primary',
        cardClass: 'border-primary',
    },
    {
        id: 'pilates-mat',
        time: '09:30',
        duration: trans(':minutes min', { minutes: '45' }),
        name: trans('Pilates Mat'),
        instructor: 'Jonah Reid',
        fillClass: 'w-10/12',
        barClass: 'bg-warning',
        status: trans(':count spots left', { count: '2' }),
        statusClass: 'text-warning-foreground',
        cardClass: 'border-border',
    },
    {
        id: 'power-vinyasa',
        time: '18:30',
        duration: trans(':minutes min', { minutes: '75' }),
        name: trans('Power Vinyasa'),
        instructor: 'Priya Shah',
        fillClass: 'w-full',
        barClass: 'bg-sage-500',
        status: trans('Full · :count waiting', { count: '3' }),
        statusClass: 'text-muted-foreground',
        cardClass: 'border-border',
    },
];
</script>

<template>
    <figure
        class="home-example-timetable rounded-xl border border-border bg-card p-5 shadow-card md:p-6"
    >
        <figcaption
            class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1"
        >
            <span class="heading-sm">{{ trans('Tuesday 8 December') }}</span>
            <span class="copy-xs text-muted-foreground">{{
                trans('An example timetable')
            }}</span>
        </figcaption>
        <ul class="mt-5 flex flex-col gap-3">
            <li
                v-for="session in sessions"
                :key="session.id"
                class="flex flex-wrap items-center gap-x-5 gap-y-3 rounded-xl border bg-card px-4 py-4"
                :class="session.cardClass"
            >
                <div class="w-16">
                    <p class="heading-sm font-extrabold tabular-nums">
                        {{ session.time }}
                    </p>
                    <p class="copy-xs text-muted-foreground">
                        {{ session.duration }}
                    </p>
                </div>
                <div class="min-w-0 flex-1 basis-40">
                    <h3 class="heading-xs">{{ session.name }}</h3>
                    <p class="copy-sm text-muted-foreground">
                        {{ trans('with :name', { name: session.instructor }) }}
                    </p>
                    <div
                        class="mt-2 h-1.5 max-w-60 overflow-hidden rounded-full bg-muted"
                        aria-hidden="true"
                    >
                        <div
                            class="h-full rounded-full"
                            :class="[session.fillClass, session.barClass]"
                        />
                    </div>
                </div>
                <p
                    class="w-full copy-sm font-bold sm:w-auto"
                    :class="session.statusClass"
                >
                    {{ session.status }}
                </p>
            </li>
        </ul>
    </figure>
</template>
