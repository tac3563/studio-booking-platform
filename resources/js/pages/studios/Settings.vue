<script setup lang="ts">
import { Form, Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import StudioSettingsController from '@/actions/App/Http/Controllers/Studios/StudioSettingsController';
import InputError from '@/components/InputError.vue';
import TimezoneSelect from '@/components/studios/TimezoneSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { edit } from '@/routes/studios/settings';
import type { CurrentStudio, StudioSettings } from '@/types';

defineProps<{
    settings: StudioSettings;
    timezones: string[];
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: edit(studio.slug) },
        { title: trans('Settings'), href: edit(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans(':name settings', { name: studio.name })" />

    <div class="studios-settings max-w-xl p-4 md:p-6">
        <h1 class="heading-lg">{{ trans('Studio settings') }}</h1>
        <p class="mt-1 copy-md text-muted-foreground">
            {{ trans('How your studio appears and runs.') }}
        </p>

        <Form
            v-bind="StudioSettingsController.update.form(studio.slug)"
            class="mt-8 flex flex-col gap-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">{{ trans('Studio name') }}</Label>
                <Input
                    id="name"
                    name="name"
                    required
                    maxlength="100"
                    autocomplete="organization"
                    :default-value="settings.name"
                    :aria-invalid="!!errors.name || undefined"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="timezone">{{ trans('Timezone') }}</Label>
                <TimezoneSelect
                    id="timezone"
                    :timezones="timezones"
                    :default-value="settings.timezone"
                    :invalid="!!errors.timezone"
                />
                <InputError :message="errors.timezone" />
            </div>

            <div class="grid gap-2">
                <Label for="cancellation_window_hours">{{
                    trans('Free cancellation up to (hours before class)')
                }}</Label>
                <Input
                    id="cancellation_window_hours"
                    name="cancellation_window_hours"
                    type="number"
                    inputmode="numeric"
                    min="0"
                    max="168"
                    required
                    class="w-32"
                    aria-describedby="cancellation_window_hours_help"
                    :default-value="settings.cancellationWindowHours"
                    :aria-invalid="
                        !!errors.cancellation_window_hours || undefined
                    "
                />
                <p
                    id="cancellation_window_hours_help"
                    class="copy-xs text-muted-foreground"
                >
                    {{
                        trans(
                            'Cancel earlier than this and the credit comes back. Later, the studio keeps it.',
                        )
                    }}
                </p>
                <InputError :message="errors.cancellation_window_hours" />
            </div>

            <div>
                <Button
                    :disabled="processing"
                    class="h-11 rounded-lg px-5 font-bold"
                >
                    {{ trans('Save settings') }}
                </Button>
            </div>
        </Form>
    </div>
</template>
