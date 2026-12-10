<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import ClassScheduleEndController from '@/actions/App/Http/Controllers/Timetable/ClassScheduleEndController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ClassScheduleSummary } from '@/types';

defineProps<{
    studioSlug: string;
    schedule: ClassScheduleSummary;
    label: string;
    today: string;
}>();
</script>

<template>
    <Dialog>
        <DialogTrigger as-child>
            <Button
                variant="outline"
                size="sm"
                :aria-label="trans('End :class', { class: label })"
            >
                {{ trans('End') }}
            </Button>
        </DialogTrigger>
        <DialogContent class="studios-end-schedule-dialog">
            <Form
                v-bind="
                    ClassScheduleEndController.store.form({
                        studio: studioSlug,
                        schedule: schedule.id,
                    })
                "
                class="flex flex-col gap-6"
                v-slot="{ errors, processing }"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        trans('End :class', { class: label })
                    }}</DialogTitle>
                    <DialogDescription>
                        {{
                            trans(
                                'No classes run after this date: any already on the timetable are cancelled and anyone booked is refunded. To change the time or instructor, end this one and add a new class.',
                            )
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label :for="`ends-on-${schedule.id}`">{{
                        trans('Last day')
                    }}</Label>
                    <Input
                        :id="`ends-on-${schedule.id}`"
                        name="ends_on"
                        type="date"
                        required
                        :min="
                            schedule.startsOn > today
                                ? schedule.startsOn
                                : today
                        "
                        :default-value="
                            schedule.startsOn > today
                                ? schedule.startsOn
                                : today
                        "
                        :aria-invalid="!!errors.ends_on || undefined"
                    />
                    <InputError :message="errors.ends_on" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">
                            {{ trans('Keep it') }}
                        </Button>
                    </DialogClose>
                    <Button :disabled="processing">
                        {{ trans('End class') }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
