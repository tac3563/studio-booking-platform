<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ClassTypeDetails } from '@/types';

defineProps<{
    classType?: ClassTypeDetails;
    errors: Partial<Record<string, string>>;
}>();
</script>

<template>
    <div class="studios-class-type-fields flex flex-col gap-6">
        <div class="grid gap-2">
            <Label for="name">{{ trans('Name') }}</Label>
            <Input
                id="name"
                name="name"
                required
                maxlength="100"
                :default-value="classType?.name"
                :placeholder="trans('Power Vinyasa')"
                :aria-invalid="!!errors.name || undefined"
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="description">{{
                trans('Description (optional)')
            }}</Label>
            <textarea
                id="description"
                name="description"
                rows="3"
                maxlength="500"
                class="w-full rounded-md border border-input bg-transparent px-3 py-2 copy-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive dark:bg-input/30"
                :value="classType?.description ?? ''"
                :aria-invalid="!!errors.description || undefined"
            ></textarea>
            <InputError :message="errors.description" />
        </div>

        <div class="flex flex-wrap gap-6">
            <div class="grid gap-2">
                <Label for="duration_minutes">{{
                    trans('Length (minutes)')
                }}</Label>
                <Input
                    id="duration_minutes"
                    name="duration_minutes"
                    type="number"
                    inputmode="numeric"
                    min="5"
                    max="300"
                    required
                    class="w-32"
                    :default-value="classType?.durationMinutes ?? 60"
                    :aria-invalid="!!errors.duration_minutes || undefined"
                />
                <InputError :message="errors.duration_minutes" />
            </div>

            <div class="grid gap-2">
                <Label for="capacity">{{ trans('Places') }}</Label>
                <Input
                    id="capacity"
                    name="capacity"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    max="500"
                    required
                    class="w-32"
                    :default-value="classType?.capacity ?? 12"
                    :aria-invalid="!!errors.capacity || undefined"
                />
                <InputError :message="errors.capacity" />
            </div>
        </div>
    </div>
</template>
