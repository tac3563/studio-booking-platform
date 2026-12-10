<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { CreditPackDetails } from '@/types';

defineProps<{
    creditPack?: CreditPackDetails;
    errors: Partial<Record<string, string>>;
}>();
</script>

<template>
    <div class="studios-credit-pack-fields flex flex-col gap-6">
        <div class="grid gap-2">
            <Label for="name">{{ trans('Name') }}</Label>
            <Input
                id="name"
                name="name"
                required
                maxlength="60"
                :default-value="creditPack?.name"
                :placeholder="trans('5-class pack')"
                :aria-invalid="!!errors.name || undefined"
            />
            <InputError :message="errors.name" />
        </div>

        <div class="flex flex-wrap gap-6">
            <div class="grid gap-2">
                <Label for="credits">{{ trans('Credits') }}</Label>
                <Input
                    id="credits"
                    name="credits"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    max="100"
                    required
                    class="w-32"
                    :default-value="creditPack?.credits ?? 5"
                    :aria-invalid="!!errors.credits || undefined"
                />
                <InputError :message="errors.credits" />
            </div>

            <div class="grid gap-2">
                <Label for="price">{{ trans('Price (£)') }}</Label>
                <Input
                    id="price"
                    name="price"
                    inputmode="decimal"
                    required
                    class="w-32"
                    :default-value="creditPack?.price"
                    :placeholder="trans('55.00')"
                    :aria-invalid="!!errors.price || undefined"
                />
                <InputError :message="errors.price" />
            </div>
        </div>

        <div class="flex items-center gap-3">
            <input type="hidden" name="active" value="0" />
            <input
                id="active"
                type="checkbox"
                name="active"
                value="1"
                class="size-4 accent-primary"
                :checked="creditPack?.active ?? true"
            />
            <Label for="active">{{ trans('On sale to members') }}</Label>
        </div>
    </div>
</template>
