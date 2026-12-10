<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { trans, transChoice } from 'laravel-vue-i18n';
import { ref } from 'vue';
import ClassSessionCancellationController from '@/actions/App/Http/Controllers/Timetable/ClassSessionCancellationController';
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
import type { StudioSession } from '@/types';

defineProps<{
    studioSlug: string;
    session: StudioSession;
    dayLabel: string;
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
                    trans('Cancel :class on :day at :time', {
                        class: session.classTypeName,
                        day: dayLabel,
                        time: session.startsAt,
                    })
                "
            >
                {{ trans('Cancel class') }}
            </Button>
        </DialogTrigger>
        <DialogContent class="studios-cancel-session-dialog">
            <Form
                v-bind="
                    ClassSessionCancellationController.store.form({
                        studio: studioSlug,
                        session: session.id,
                    })
                "
                class="flex flex-col gap-6"
                @success="open = false"
                v-slot="{ processing }"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        trans('Cancel :class on :day at :time?', {
                            class: session.classTypeName,
                            day: dayLabel,
                            time: session.startsAt,
                        })
                    }}</DialogTitle>
                    <DialogDescription>
                        {{
                            session.placesTaken === 0
                                ? trans(
                                      "Nobody is booked yet. This can't be undone.",
                                  )
                                : transChoice(
                                      "The :count person booked gets their credit back and an email. This can't be undone.|The :count people booked get their credits back and an email. This can't be undone.",
                                      session.placesTaken,
                                      { count: String(session.placesTaken) },
                                  )
                        }}
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">
                            {{ trans('Keep the class') }}
                        </Button>
                    </DialogClose>
                    <Button :disabled="processing" variant="destructive">
                        {{ trans('Cancel class') }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
