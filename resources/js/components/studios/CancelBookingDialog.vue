<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { ref } from 'vue';
import BookingCancellationController from '@/actions/App/Http/Controllers/Bookings/BookingCancellationController';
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
import type { UpcomingBooking } from '@/types';

defineProps<{
    studioSlug: string;
    booking: UpcomingBooking;
}>();

const open = ref(false);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button
                variant="outline"
                size="sm"
                :aria-label="
                    trans('Cancel :class on :date', {
                        class: booking.classTypeName,
                        date: booking.date,
                    })
                "
            >
                {{ trans('Cancel') }}
            </Button>
        </DialogTrigger>
        <DialogContent class="studios-cancel-booking-dialog">
            <Form
                v-bind="
                    BookingCancellationController.store.form({
                        studio: studioSlug,
                        booking: booking.id,
                    })
                "
                class="flex flex-col gap-6"
                @success="open = false"
                v-slot="{ processing }"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        trans('Cancel :class?', {
                            class: booking.classTypeName,
                        })
                    }}</DialogTitle>
                    <DialogDescription>
                        {{
                            booking.refundable
                                ? trans(
                                      "You'll get your credit back, and your place goes to someone else.",
                                  )
                                : trans(
                                      "It's inside the cancellation window, so you won't get your credit back.",
                                  )
                        }}
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">
                            {{ trans('Keep my place') }}
                        </Button>
                    </DialogClose>
                    <Button
                        :disabled="processing"
                        :variant="
                            booking.refundable ? 'default' : 'destructive'
                        "
                    >
                        {{ trans('Cancel booking') }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
