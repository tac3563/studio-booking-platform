<script setup lang="ts">
import { Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { create, edit, index } from '@/routes/studios/class-types';
import { edit as settings } from '@/routes/studios/settings';
import type { ClassTypeSummary, CurrentStudio } from '@/types';

defineProps<{
    classTypes: ClassTypeSummary[];
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: settings(studio.slug) },
        { title: trans('Class types'), href: index(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans(':name class types', { name: studio.name })" />

    <div class="studios-class-types-index p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="heading-lg">{{ trans('Class types') }}</h1>
                <p class="mt-1 copy-md text-muted-foreground">
                    {{
                        trans(
                            'The kinds of class you run. The timetable is built from these.',
                        )
                    }}
                </p>
            </div>
            <Button as-child class="h-11 rounded-lg px-5 font-bold">
                <Link :href="create(studio.slug)">
                    <Plus />
                    {{ trans('Add a class type') }}
                </Link>
            </Button>
        </div>

        <div
            v-if="classTypes.length === 0"
            class="mt-8 rounded-xl border border-dashed border-border-strong bg-card p-8 text-center"
        >
            <h2 class="heading-sm">{{ trans('No class types yet') }}</h2>
            <p class="mt-1 copy-sm text-muted-foreground">
                {{ trans('Add one, like "Vinyasa, 60 minutes, 18 places".') }}
            </p>
        </div>

        <ul
            v-else
            class="mt-8 divide-y divide-border rounded-xl border border-border bg-card"
        >
            <li
                v-for="classType in classTypes"
                :key="classType.id"
                class="flex flex-wrap items-center justify-between gap-4 px-5 py-4"
            >
                <div>
                    <h2 class="heading-xs">{{ classType.name }}</h2>
                    <p class="copy-sm text-muted-foreground">
                        {{
                            trans(':minutes min · :places places', {
                                minutes: String(classType.durationMinutes),
                                places: String(classType.capacity),
                            })
                        }}
                    </p>
                </div>
                <Button as-child variant="outline" size="sm">
                    <Link
                        :href="
                            edit({
                                studio: studio.slug,
                                classType: classType.id,
                            })
                        "
                        :aria-label="
                            trans('Edit :name', { name: classType.name })
                        "
                    >
                        {{ trans('Edit') }}
                    </Link>
                </Button>
            </li>
        </ul>
    </div>
</template>
