<script setup lang="ts">
import { Form, Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import CreditPackController from '@/actions/App/Http/Controllers/Payments/CreditPackController';
import CreditPackFields from '@/components/studios/CreditPackFields.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { create, index } from '@/routes/studios/credit-packs';
import { edit as settings } from '@/routes/studios/settings';
import type { CurrentStudio } from '@/types';

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: settings(studio.slug) },
        { title: trans('Credit packs'), href: index(studio.slug) },
        { title: trans('Add'), href: create(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans('Add a credit pack')" />

    <div class="studios-credit-packs-create max-w-xl p-4 md:p-6">
        <h1 class="heading-lg">{{ trans('Add a credit pack') }}</h1>

        <Form
            v-bind="CreditPackController.store.form(studio.slug)"
            class="mt-8 flex flex-col gap-6"
            v-slot="{ errors, processing }"
        >
            <CreditPackFields :errors="errors" />
            <div>
                <Button
                    :disabled="processing"
                    class="h-11 rounded-lg px-5 font-bold"
                >
                    {{ trans('Add credit pack') }}
                </Button>
            </div>
        </Form>
    </div>
</template>
