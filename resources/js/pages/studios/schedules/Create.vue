<script setup lang="ts">
import { Form, Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import ClassScheduleController from '@/actions/App/Http/Controllers/Timetable/ClassScheduleController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { isoWeekdays, weekdayName } from '@/lib/weekdays';
import { dashboard } from '@/routes';
import { create as createClassType } from '@/routes/studios/class-types';
import { create, index } from '@/routes/studios/schedules';
import { edit as settings } from '@/routes/studios/settings';
import type { CurrentStudio, ScheduleOption } from '@/types';

defineProps<{
    classTypes: ScheduleOption[];
    instructors: ScheduleOption[];
    today: string;
    timezone: string;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 copy-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive dark:bg-input/30';

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: settings(studio.slug) },
        { title: trans('Timetable'), href: index(studio.slug) },
        { title: trans('Add'), href: create(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans('Add a weekly class')" />

    <div class="studios-schedules-create max-w-xl p-4 md:p-6">
        <h1 class="heading-lg">{{ trans('Add a weekly class') }}</h1>

        <div
            v-if="classTypes.length === 0"
            class="mt-8 rounded-xl border border-dashed border-border-strong bg-card p-8"
        >
            <h2 class="heading-sm">{{ trans('Add a class type first') }}</h2>
            <p class="mt-1 copy-sm text-muted-foreground">
                {{
                    trans(
                        'Weekly classes are made from class types, which set the length and places.',
                    )
                }}
            </p>
            <Button as-child class="mt-4">
                <Link :href="createClassType(studio.slug)">
                    {{ trans('Add a class type') }}
                </Link>
            </Button>
        </div>

        <Form
            v-else
            v-bind="ClassScheduleController.store.form(studio.slug)"
            class="mt-8 flex flex-col gap-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="class_type_id">{{ trans('Class type') }}</Label>
                <select
                    id="class_type_id"
                    name="class_type_id"
                    required
                    :class="selectClass"
                    :aria-invalid="!!errors.class_type_id || undefined"
                >
                    <option
                        v-for="classType in classTypes"
                        :key="classType.id"
                        :value="classType.id"
                    >
                        {{ classType.name }}
                    </option>
                </select>
                <InputError :message="errors.class_type_id" />
            </div>

            <div class="grid gap-2">
                <Label for="instructor_id">{{ trans('Instructor') }}</Label>
                <select
                    id="instructor_id"
                    name="instructor_id"
                    required
                    :class="selectClass"
                    :aria-invalid="!!errors.instructor_id || undefined"
                >
                    <option
                        v-for="instructor in instructors"
                        :key="instructor.id"
                        :value="instructor.id"
                    >
                        {{ instructor.name }}
                    </option>
                </select>
                <InputError :message="errors.instructor_id" />
            </div>

            <div class="flex flex-wrap gap-6">
                <div class="grid min-w-40 flex-1 gap-2">
                    <Label for="weekday">{{ trans('Day') }}</Label>
                    <select
                        id="weekday"
                        name="weekday"
                        required
                        :class="selectClass"
                        :aria-invalid="!!errors.weekday || undefined"
                    >
                        <option
                            v-for="weekday in isoWeekdays"
                            :key="weekday"
                            :value="weekday"
                        >
                            {{ weekdayName(weekday) }}
                        </option>
                    </select>
                    <InputError :message="errors.weekday" />
                </div>

                <div class="grid gap-2">
                    <Label for="starts_at">{{ trans('Start time') }}</Label>
                    <Input
                        id="starts_at"
                        name="starts_at"
                        type="time"
                        required
                        class="w-32"
                        default-value="18:30"
                        :aria-invalid="!!errors.starts_at || undefined"
                    />
                    <InputError :message="errors.starts_at" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="starts_on">{{ trans('First week') }}</Label>
                <Input
                    id="starts_on"
                    name="starts_on"
                    type="date"
                    required
                    class="w-48"
                    :min="today"
                    :default-value="today"
                    :aria-invalid="!!errors.starts_on || undefined"
                />
                <p class="copy-xs text-muted-foreground">
                    {{
                        trans(
                            'The first class is on the chosen day, on or after this date. Times are in :timezone.',
                            { timezone },
                        )
                    }}
                </p>
                <InputError :message="errors.starts_on" />
            </div>

            <div>
                <Button
                    :disabled="processing"
                    class="h-11 rounded-lg px-5 font-bold"
                >
                    {{ trans('Add to timetable') }}
                </Button>
            </div>
        </Form>
    </div>
</template>
