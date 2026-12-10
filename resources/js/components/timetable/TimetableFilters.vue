<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { Label } from '@/components/ui/label';
import { show } from '@/routes/timetable';
import type { ScheduleOption, TimetableFilters } from '@/types';

const props = defineProps<{
    studioSlug: string;
    weekStart: string;
    filters: TimetableFilters;
    classTypes: ScheduleOption[];
    instructors: ScheduleOption[];
}>();

const selectClass =
    'h-11 w-full rounded-lg border border-input bg-card px-3 copy-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

function applyFilter(name: 'class_type' | 'instructor', value: string): void {
    const query: Record<string, string> = { week: props.weekStart };
    const classType =
        name === 'class_type' ? value : String(props.filters.classType ?? '');
    const instructor =
        name === 'instructor' ? value : String(props.filters.instructor ?? '');

    if (classType !== '') {
        query.class_type = classType;
    }

    if (instructor !== '') {
        query.instructor = instructor;
    }

    router.get(show(props.studioSlug, { query }), {}, { preserveScroll: true });
}
</script>

<template>
    <form
        class="timetable-filters flex flex-wrap gap-4"
        role="search"
        :aria-label="trans('Filter classes')"
        @submit.prevent
    >
        <div class="grid min-w-48 flex-1 gap-2">
            <Label for="filter-class-type">{{ trans('Class') }}</Label>
            <select
                id="filter-class-type"
                :class="selectClass"
                @change="
                    applyFilter(
                        'class_type',
                        ($event.target as HTMLSelectElement).value,
                    )
                "
            >
                <option value="" :selected="filters.classType === null">
                    {{ trans('All classes') }}
                </option>
                <option
                    v-for="classType in classTypes"
                    :key="classType.id"
                    :value="classType.id"
                    :selected="filters.classType === classType.id"
                >
                    {{ classType.name }}
                </option>
            </select>
        </div>
        <div class="grid min-w-48 flex-1 gap-2">
            <Label for="filter-instructor">{{ trans('Instructor') }}</Label>
            <select
                id="filter-instructor"
                :class="selectClass"
                @change="
                    applyFilter(
                        'instructor',
                        ($event.target as HTMLSelectElement).value,
                    )
                "
            >
                <option value="" :selected="filters.instructor === null">
                    {{ trans('All instructors') }}
                </option>
                <option
                    v-for="instructor in instructors"
                    :key="instructor.id"
                    :value="instructor.id"
                    :selected="filters.instructor === instructor.id"
                >
                    {{ instructor.name }}
                </option>
            </select>
        </div>
    </form>
</template>
