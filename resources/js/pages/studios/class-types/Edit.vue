<script setup lang="ts">
import { Form, Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import ClassTypeController from '@/actions/App/Http/Controllers/Timetable/ClassTypeController';
import ClassTypeFields from '@/components/studios/ClassTypeFields.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { edit, index } from '@/routes/studios/class-types';
import { edit as settings } from '@/routes/studios/settings';
import type { ClassTypeDetails, CurrentStudio } from '@/types';

const props = defineProps<{
    classType: ClassTypeDetails;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: settings(studio.slug) },
        { title: trans('Class types'), href: index(studio.slug) },
        {
            title: props.classType.name,
            href: edit({ studio: studio.slug, classType: props.classType.id }),
        },
    ],
});
</script>

<template>
    <Head :title="trans('Edit :name', { name: classType.name })" />

    <div class="studios-class-types-edit max-w-xl p-4 md:p-6">
        <h1 class="heading-lg">
            {{ trans('Edit :name', { name: classType.name }) }}
        </h1>
        <p class="mt-1 copy-md text-muted-foreground">
            {{
                trans(
                    'Changes apply to classes generated from now on. Classes already on the timetable keep their places.',
                )
            }}
        </p>

        <Form
            v-bind="
                ClassTypeController.update.form({
                    studio: studio.slug,
                    classType: classType.id,
                })
            "
            class="mt-8 flex flex-col gap-6"
            v-slot="{ errors, processing }"
        >
            <ClassTypeFields :class-type="classType" :errors="errors" />
            <div>
                <Button
                    :disabled="processing"
                    class="h-11 rounded-lg px-5 font-bold"
                >
                    {{ trans('Save class type') }}
                </Button>
            </div>
        </Form>
    </div>
</template>
