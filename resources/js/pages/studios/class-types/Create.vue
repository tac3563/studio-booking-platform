<script setup lang="ts">
import { Form, Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import ClassTypeController from '@/actions/App/Http/Controllers/Timetable/ClassTypeController';
import ClassTypeFields from '@/components/studios/ClassTypeFields.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { create, index } from '@/routes/studios/class-types';
import { edit as settings } from '@/routes/studios/settings';
import type { CurrentStudio } from '@/types';

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: settings(studio.slug) },
        { title: trans('Class types'), href: index(studio.slug) },
        { title: trans('Add'), href: create(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans('Add a class type')" />

    <div class="studios-class-types-create max-w-xl p-4 md:p-6">
        <h1 class="heading-lg">{{ trans('Add a class type') }}</h1>

        <Form
            v-bind="ClassTypeController.store.form(studio.slug)"
            class="mt-8 flex flex-col gap-6"
            v-slot="{ errors, processing }"
        >
            <ClassTypeFields :errors="errors" />
            <div>
                <Button
                    :disabled="processing"
                    class="h-11 rounded-lg px-5 font-bold"
                >
                    {{ trans('Add class type') }}
                </Button>
            </div>
        </Form>
    </div>
</template>
