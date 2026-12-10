<script setup lang="ts">
type Props = {
    id: string;
    timezones: string[];
    defaultValue: string;
    invalid?: boolean;
};

defineProps<Props>();
</script>

<template>
    <select
        :id="id"
        name="timezone"
        required
        class="studios-timezone-select h-9 w-full rounded-md border border-input bg-transparent px-3 copy-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive dark:bg-input/30"
        :aria-invalid="invalid || undefined"
    >
        <option
            v-for="timezone in timezones"
            :key="timezone"
            :value="timezone"
            :selected="timezone === defaultValue"
        >
            {{ timezone }}
        </option>
    </select>
</template>
