<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { trans, transChoice } from 'laravel-vue-i18n';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { create, edit, index } from '@/routes/studios/credit-packs';
import { edit as settings } from '@/routes/studios/settings';
import type { CreditPackSummary, CurrentStudio } from '@/types';

defineProps<{
    creditPacks: CreditPackSummary[];
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: settings(studio.slug) },
        { title: trans('Credit packs'), href: index(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans(':name credit packs', { name: studio.name })" />

    <div class="studios-credit-packs-index p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="heading-lg">{{ trans('Credit packs') }}</h1>
                <p class="mt-1 copy-md text-muted-foreground">
                    {{
                        trans(
                            'What members can buy. Each credit books one class; a drop-in is a 1-credit pack.',
                        )
                    }}
                </p>
            </div>
            <Button as-child class="h-11 rounded-lg px-5 font-bold">
                <Link :href="create(studio.slug)">
                    <Plus />
                    {{ trans('Add a credit pack') }}
                </Link>
            </Button>
        </div>

        <div
            v-if="creditPacks.length === 0"
            class="mt-8 rounded-xl border border-dashed border-border-strong bg-card p-8 text-center"
        >
            <h2 class="heading-sm">{{ trans('No credit packs yet') }}</h2>
            <p class="mt-1 copy-sm text-muted-foreground">
                {{ trans('Add one, like "5-class pack, 5 credits, £55".') }}
            </p>
        </div>

        <ul
            v-else
            class="mt-8 divide-y divide-border rounded-xl border border-border bg-card"
        >
            <li
                v-for="pack in creditPacks"
                :key="pack.id"
                class="flex flex-wrap items-center justify-between gap-4 px-5 py-4"
            >
                <div>
                    <h2 class="heading-xs">
                        {{ pack.name }}
                        <span
                            v-if="!pack.active"
                            class="ml-2 rounded-full bg-muted px-2 py-0.5 copy-xs font-bold text-muted-foreground"
                            >{{ trans('Not on sale') }}</span
                        >
                    </h2>
                    <p class="copy-sm text-muted-foreground">
                        {{
                            transChoice(
                                ':count credit|:count credits',
                                pack.credits,
                                {
                                    count: String(pack.credits),
                                },
                            )
                        }}
                        · {{ pack.price }}
                    </p>
                </div>
                <Button as-child variant="outline" size="sm">
                    <Link
                        :href="
                            edit({ studio: studio.slug, creditPack: pack.id })
                        "
                        :aria-label="trans('Edit :name', { name: pack.name })"
                    >
                        {{ trans('Edit') }}
                    </Link>
                </Button>
            </li>
        </ul>
    </div>
</template>
