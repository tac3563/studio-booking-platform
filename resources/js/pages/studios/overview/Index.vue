<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans, transChoice } from 'laravel-vue-i18n';
import { dashboard } from '@/routes';
import { index } from '@/routes/studios/overview';
import { edit as settings } from '@/routes/studios/settings';
import type { ClassTypeFill, CurrentStudio, StudioWeekOverview } from '@/types';

defineProps<{
    week: StudioWeekOverview;
    fillByClassType: ClassTypeFill[];
    fillWeeks: number;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: settings(studio.slug) },
        { title: trans('Overview'), href: index(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans(':name overview', { name: studio.name })" />

    <div class="studios-overview-index p-4 md:p-6">
        <h1 class="heading-lg">{{ trans('Overview') }}</h1>
        <p class="mt-1 copy-md text-muted-foreground">
            {{ week.label }} · {{ trans('Monday to Sunday') }}
        </p>

        <section class="mt-8" aria-labelledby="overview-week-heading">
            <h2 id="overview-week-heading" class="sr-only">
                {{ trans('This week') }}
            </h2>
            <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl border border-border bg-card p-5">
                    <dt class="copy-label text-primary">
                        {{ trans('Places booked') }}
                    </dt>
                    <dd class="mt-2 heading-xl tabular-nums">
                        {{ week.placesBooked }}
                    </dd>
                    <dd class="mt-1 copy-sm text-muted-foreground">
                        {{
                            transChoice(
                                'across :count class|across :count classes',
                                week.classes,
                                { count: String(week.classes) },
                            )
                        }}
                    </dd>
                </div>

                <div class="rounded-xl border border-border bg-card p-5">
                    <dt class="copy-label text-primary">
                        {{ trans('How full') }}
                    </dt>
                    <dd class="mt-2 heading-xl tabular-nums">
                        {{
                            week.percentFull === null
                                ? '–'
                                : trans(':percent%', {
                                      percent: String(week.percentFull),
                                  })
                        }}
                    </dd>
                    <dd class="mt-1 copy-sm text-muted-foreground">
                        {{
                            week.percentFull === null
                                ? trans('No classes this week')
                                : trans(':booked of :capacity places', {
                                      booked: String(week.placesBooked),
                                      capacity: String(week.capacity),
                                  })
                        }}
                    </dd>
                </div>

                <div class="rounded-xl border border-border bg-card p-5">
                    <dt class="copy-label text-primary">
                        {{ trans('Credit sales') }}
                    </dt>
                    <dd class="mt-2 heading-xl tabular-nums">
                        {{ week.sales.total }}
                    </dd>
                    <dd class="mt-1 copy-sm text-muted-foreground">
                        {{
                            transChoice(
                                ':count pack sold|:count packs sold',
                                week.sales.count,
                                { count: String(week.sales.count) },
                            )
                        }}
                        ·
                        {{
                            transChoice(
                                ':count credit|:count credits',
                                week.sales.credits,
                                { count: String(week.sales.credits) },
                            )
                        }}
                    </dd>
                </div>

                <div class="rounded-xl border border-border bg-card p-5">
                    <dt class="copy-label text-primary">
                        {{ trans('New members') }}
                    </dt>
                    <dd class="mt-2 heading-xl tabular-nums">
                        {{ week.newMembers }}
                    </dd>
                    <dd class="mt-1 copy-sm text-muted-foreground">
                        {{ trans('joined this week') }}
                    </dd>
                </div>
            </dl>
        </section>

        <section
            class="mt-10 max-w-3xl"
            aria-labelledby="overview-fill-heading"
        >
            <h2 id="overview-fill-heading" class="heading-sm">
                {{ trans('How full each class type is') }}
            </h2>
            <p class="mt-1 copy-sm text-muted-foreground">
                {{
                    transChoice(
                        'Places booked out of places available, in classes over the last :count week.|Places booked out of places available, in classes over the last :count weeks.',
                        fillWeeks,
                        { count: String(fillWeeks) },
                    )
                }}
            </p>

            <p
                v-if="fillByClassType.length === 0"
                class="mt-4 copy-sm text-muted-foreground"
            >
                {{ trans('No classes have run in that time.') }}
            </p>

            <table
                v-else
                class="mt-4 w-full rounded-xl border border-border bg-card"
            >
                <thead class="sr-only">
                    <tr>
                        <th scope="col">{{ trans('Class type') }}</th>
                        <th scope="col">{{ trans('How full') }}</th>
                        <th scope="col">{{ trans('Places booked') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="row in fillByClassType" :key="row.id">
                        <th
                            scope="row"
                            class="w-2/5 px-5 py-3 text-left copy-sm font-bold"
                        >
                            {{ row.name }}
                            <span
                                class="block copy-xs font-normal text-muted-foreground"
                                >{{
                                    transChoice(
                                        ':count class|:count classes',
                                        row.classes,
                                        { count: String(row.classes) },
                                    )
                                }}</span
                            >
                        </th>
                        <td class="py-3">
                            <div
                                class="h-2 overflow-hidden rounded-full bg-muted"
                                aria-hidden="true"
                            >
                                <div
                                    class="h-full rounded-full bg-primary"
                                    :style="{
                                        width: `${Math.min(row.percentFull, 100)}%`,
                                    }"
                                ></div>
                            </div>
                        </td>
                        <td
                            class="w-28 px-5 py-3 text-right copy-sm tabular-nums"
                        >
                            <span class="font-bold">{{
                                trans(':percent%', {
                                    percent: String(row.percentFull),
                                })
                            }}</span>
                            <span class="block copy-xs text-muted-foreground">{{
                                trans(':booked of :capacity', {
                                    booked: String(row.placesBooked),
                                    capacity: String(row.capacity),
                                })
                            }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
