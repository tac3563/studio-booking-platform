<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { trans, transChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';
import ClassSessionBookingController from '@/actions/App/Http/Controllers/Bookings/ClassSessionBookingController';
import WaitlistEntryController from '@/actions/App/Http/Controllers/Waitlist/WaitlistEntryController';
import { Button } from '@/components/ui/button';
import { index as bookings } from '@/routes/studios/bookings';
import type { TimetableSession } from '@/types';

const props = defineProps<{
    session: TimetableSession;
    studioSlug: string;
    canBook: boolean;
}>();

const open = computed(
    () =>
        props.canBook &&
        !props.session.booked &&
        !props.session.cancelled &&
        !props.session.started,
);

const bookable = computed(() => open.value && props.session.placesLeft > 0);

const canWait = computed(() => open.value && props.session.placesLeft === 0);

const sessionRoute = computed(() => ({
    studio: props.studioSlug,
    session: props.session.id,
}));
</script>

<template>
    <article
        class="timetable-session-card flex flex-wrap items-center gap-x-5 gap-y-3 rounded-xl border border-border bg-card px-4 py-4"
        :class="{ 'opacity-60': session.cancelled }"
    >
        <div class="w-16">
            <p class="heading-sm font-extrabold tabular-nums">
                {{ session.startsAt }}
            </p>
            <p class="copy-xs text-muted-foreground">
                {{
                    trans(':minutes min', {
                        minutes: String(session.durationMinutes),
                    })
                }}
            </p>
        </div>
        <div class="min-w-0 flex-1 basis-40">
            <h3
                class="heading-xs"
                :class="{ 'line-through': session.cancelled }"
            >
                {{ session.classTypeName }}
            </h3>
            <p
                v-if="session.instructorName"
                class="copy-sm text-muted-foreground"
            >
                {{ trans('with :name', { name: session.instructorName }) }}
            </p>
        </div>
        <p
            v-if="session.cancelled"
            class="w-full copy-sm font-bold text-destructive sm:w-auto"
        >
            {{ trans('Cancelled') }}
        </p>
        <template v-else>
            <p
                class="copy-sm font-bold"
                :class="
                    session.placesLeft > 0
                        ? 'text-muted-foreground'
                        : 'text-destructive'
                "
            >
                {{
                    session.placesLeft > 0
                        ? transChoice(
                              ':count place left|:count places left',
                              session.placesLeft,
                              { count: String(session.placesLeft) },
                          )
                        : trans('Full')
                }}
            </p>
            <Link
                v-if="session.booked"
                :href="bookings(studioSlug)"
                class="rounded-full bg-accent px-3 py-1 copy-xs font-bold text-accent-foreground"
                :aria-label="trans('Booked. See your bookings to cancel.')"
            >
                {{ trans('Booked') }}
            </Link>
            <Form
                v-else-if="bookable"
                v-bind="ClassSessionBookingController.store.form(sessionRoute)"
                :options="{ preserveScroll: true }"
                v-slot="{ processing }"
            >
                <Button
                    :disabled="processing"
                    size="sm"
                    class="font-bold"
                    :aria-label="
                        trans('Book :class at :time', {
                            class: session.classTypeName,
                            time: session.startsAt,
                        })
                    "
                >
                    {{ trans('Book') }}
                </Button>
            </Form>
            <template v-else-if="canWait && session.waitlisted">
                <p
                    class="rounded-full bg-accent px-3 py-1 copy-xs font-bold text-accent-foreground"
                >
                    {{ trans('On the waitlist') }}
                </p>
                <Form
                    v-bind="WaitlistEntryController.destroy.form(sessionRoute)"
                    :options="{ preserveScroll: true }"
                    v-slot="{ processing }"
                >
                    <Button
                        :disabled="processing"
                        size="sm"
                        variant="outline"
                        :aria-label="
                            trans('Leave the waitlist for :class at :time', {
                                class: session.classTypeName,
                                time: session.startsAt,
                            })
                        "
                    >
                        {{ trans('Leave') }}
                    </Button>
                </Form>
            </template>
            <Form
                v-else-if="canWait"
                v-bind="WaitlistEntryController.store.form(sessionRoute)"
                :options="{ preserveScroll: true }"
                v-slot="{ processing }"
            >
                <Button
                    :disabled="processing"
                    size="sm"
                    variant="outline"
                    class="font-bold"
                    :aria-label="
                        trans('Join the waitlist for :class at :time', {
                            class: session.classTypeName,
                            time: session.startsAt,
                        })
                    "
                >
                    {{ trans('Join waitlist') }}
                </Button>
            </Form>
        </template>
    </article>
</template>
