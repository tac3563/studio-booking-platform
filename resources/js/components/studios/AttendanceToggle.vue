<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import AttendanceController from '@/actions/App/Http/Controllers/Register/AttendanceController';
import { Button } from '@/components/ui/button';
import type { RegisterBooking } from '@/types';

const props = defineProps<{
    studioSlug: string;
    sessionId: number;
    booking: RegisterBooking;
}>();

// Pressing the current status again undoes it, back to booked.
function nextStatus(status: 'attended' | 'no_show'): RegisterBooking['status'] {
    return props.booking.status === status ? 'booked' : status;
}
</script>

<template>
    <div
        class="studios-attendance-toggle flex gap-2"
        role="group"
        :aria-label="trans('Attendance for :name', { name: booking.name })"
    >
        <Form
            v-for="option in [
                { status: 'attended' as const, label: trans('Here') },
                { status: 'no_show' as const, label: trans('No-show') },
            ]"
            :key="option.status"
            v-bind="
                AttendanceController.update.form({
                    studio: studioSlug,
                    session: sessionId,
                    booking: booking.id,
                })
            "
            :options="{ preserveScroll: true }"
            v-slot="{ processing }"
        >
            <input
                type="hidden"
                name="status"
                :value="nextStatus(option.status)"
            />
            <Button
                size="sm"
                :variant="
                    booking.status === option.status ? 'default' : 'outline'
                "
                :aria-pressed="booking.status === option.status"
                :disabled="processing"
            >
                {{ option.label }}
            </Button>
        </Form>
    </div>
</template>
