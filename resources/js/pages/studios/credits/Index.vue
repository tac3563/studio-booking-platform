<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans, transChoice } from 'laravel-vue-i18n';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { index } from '@/routes/studios/credits';
import { show as publicTimetable } from '@/routes/timetable';
import type { CreditHistoryEntry, CurrentStudio } from '@/types';

defineProps<{
    balance: number;
    entries: CreditHistoryEntry[];
    previousPage: string | null;
    nextPage: string | null;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

function signedAmount(amount: number): string {
    return amount > 0 ? `+${amount}` : String(amount);
}

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: publicTimetable(studio.slug) },
        { title: trans('Your credits'), href: index(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans('Your credits at :name', { name: studio.name })" />

    <div class="studios-credits-index p-4 md:p-6">
        <h1 class="heading-lg">{{ trans('Your credits') }}</h1>
        <p class="mt-1 copy-md text-muted-foreground">
            {{
                trans('Each credit books one class at :name.', {
                    name: studio.name,
                })
            }}
        </p>

        <section
            class="mt-8 max-w-2xl rounded-xl border border-border bg-card p-5"
            aria-labelledby="credit-balance-heading"
        >
            <h2 id="credit-balance-heading" class="copy-label text-primary">
                {{ trans('Balance') }}
            </h2>
            <p class="mt-2 heading-xl tabular-nums">
                {{
                    transChoice(':count credit|:count credits', balance, {
                        count: String(balance),
                    })
                }}
            </p>
        </section>

        <section
            class="mt-8 max-w-2xl"
            aria-labelledby="credit-history-heading"
        >
            <h2 id="credit-history-heading" class="heading-sm">
                {{ trans('History') }}
            </h2>

            <p
                v-if="entries.length === 0"
                class="mt-2 copy-sm text-muted-foreground"
            >
                {{ trans('No credits yet.') }}
            </p>

            <ul
                v-else
                class="mt-3 divide-y divide-border rounded-xl border border-border bg-card"
            >
                <li
                    v-for="entry in entries"
                    :key="entry.id"
                    class="flex items-start justify-between gap-4 px-5 py-3"
                >
                    <div class="min-w-0">
                        <p class="copy-sm font-bold">{{ entry.reason }}</p>
                        <p class="copy-xs text-muted-foreground">
                            {{ entry.date }}
                            <template v-if="entry.note">
                                · {{ entry.note }}
                            </template>
                        </p>
                    </div>
                    <p
                        class="shrink-0 copy-sm font-bold tabular-nums"
                        :class="
                            entry.amount > 0
                                ? 'text-primary'
                                : 'text-muted-foreground'
                        "
                    >
                        {{ signedAmount(entry.amount) }}
                    </p>
                </li>
            </ul>

            <nav
                v-if="previousPage || nextPage"
                class="mt-4 flex gap-2"
                :aria-label="trans('Credit history pages')"
            >
                <Button
                    v-if="previousPage"
                    as-child
                    variant="outline"
                    size="sm"
                >
                    <Link :href="previousPage" preserve-scroll>{{
                        trans('Newer')
                    }}</Link>
                </Button>
                <Button v-if="nextPage" as-child variant="outline" size="sm">
                    <Link :href="nextPage" preserve-scroll>{{
                        trans('Older')
                    }}</Link>
                </Button>
            </nav>
        </section>
    </div>
</template>
