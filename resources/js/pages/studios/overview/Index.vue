<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans, transChoice } from 'laravel-vue-i18n';
import { dashboard } from '@/routes';
import { index } from '@/routes/studios/overview';
import { edit as settings } from '@/routes/studios/settings';
import type { CurrentStudio, StudioWeekOverview } from '@/types';

defineProps<{
    week: StudioWeekOverview;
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
    </div>
</template>
