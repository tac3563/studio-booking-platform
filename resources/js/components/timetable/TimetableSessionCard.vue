<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';
import type { TimetableSession } from '@/types';

defineProps<{
    session: TimetableSession;
}>();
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
        <p
            v-else
            class="w-full copy-sm font-bold text-muted-foreground sm:w-auto"
        >
            {{ trans(':count places', { count: String(session.capacity) }) }}
        </p>
    </article>
</template>
