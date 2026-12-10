<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import StudioController from '@/actions/App/Http/Controllers/Studios/StudioController';
import InputError from '@/components/InputError.vue';
import TimezoneSelect from '@/components/studios/TimezoneSelect.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { create } from '@/routes/studios';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Create a studio', href: create() },
        ],
    },
});

defineProps<{
    timezones: string[];
}>();
</script>

<template>
    <Head :title="trans('Create a studio')" />

    <div class="studios-create max-w-xl p-4 md:p-6">
        <h1 class="heading-lg">{{ trans('Create a studio') }}</h1>
        <p class="mt-1 copy-md text-muted-foreground">
            {{
                trans(
                    "You'll be its owner. You can change these later in settings.",
                )
            }}
        </p>

        <Form
            v-bind="StudioController.store.form()"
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
                    :aria-invalid="!!errors.name || undefined"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="timezone">{{ trans('Timezone') }}</Label>
                <TimezoneSelect
                    id="timezone"
                    :timezones="timezones"
                    default-value="Europe/London"
                    :invalid="!!errors.timezone"
                />
                <p class="copy-xs text-muted-foreground">
                    {{
                        trans(
                            'Class times are shown in this timezone, and stay put when the clocks change.',
                        )
                    }}
                </p>
                <InputError :message="errors.timezone" />
            </div>

            <div>
                <Button
                    :disabled="processing"
                    class="h-11 rounded-lg px-5 font-bold"
                >
                    {{ trans('Create studio') }}
                </Button>
            </div>
        </Form>
    </div>
</template>
