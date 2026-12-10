<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import StudioInvitationController from '@/actions/App/Http/Controllers/Studios/StudioInvitationController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    studioSlug: string;
    lifetimeDays: number;
}>();
</script>

<template>
    <section
        class="studios-invite-instructor-form rounded-xl border border-border bg-card p-5"
        aria-labelledby="invite-instructor-heading"
    >
        <h2 id="invite-instructor-heading" class="heading-sm">
            {{ trans('Invite an instructor') }}
        </h2>
        <p class="mt-1 copy-sm text-muted-foreground">
            {{ trans("We'll email them a link to join. It works for 7 days.") }}
        </p>
        <Form
            v-bind="StudioInvitationController.store.form(studioSlug)"
            reset-on-success
            class="mt-4 flex flex-wrap items-start gap-3"
            v-slot="{ errors, processing }"
        >
            <div class="grid min-w-60 flex-1 gap-2">
                <Label for="invite-email" class="sr-only">{{
                    trans('Email address')
                }}</Label>
                <Input
                    id="invite-email"
                    name="email"
                    type="email"
                    required
                    autocomplete="off"
                    :placeholder="trans('instructor@example.com')"
                    :aria-invalid="!!errors.email || undefined"
                />
                <InputError :message="errors.email" />
            </div>
            <Button
                :disabled="processing"
                class="h-9 rounded-lg px-4 font-bold"
            >
                {{ trans('Send invitation') }}
            </Button>
        </Form>
    </section>
</template>
