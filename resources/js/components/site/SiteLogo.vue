<script setup lang="ts">
import { CalendarCheck } from '@lucide/vue';
import { usePage } from '@inertiajs/vue3';

defineProps<{
    hideNameOnMobile?: boolean;
}>();

const name = usePage().props.name;
</script>

<template>
    <span class="site-logo flex items-center gap-3">
        <span
            class="flex size-10 items-center justify-center rounded-lg bg-primary text-primary-foreground"
            aria-hidden="true"
        >
            <CalendarCheck class="size-5" />
        </span>
        <span
            class="heading-xs whitespace-nowrap"
            :class="{ 'hidden sm:inline': hideNameOnMobile }"
            >{{ name }}</span
        >
    </span>
</template>
