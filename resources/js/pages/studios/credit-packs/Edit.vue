<script setup lang="ts">
import { Form, Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import CreditPackController from '@/actions/App/Http/Controllers/Payments/CreditPackController';
import CreditPackFields from '@/components/studios/CreditPackFields.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { edit, index } from '@/routes/studios/credit-packs';
import { edit as settings } from '@/routes/studios/settings';
import type { CreditPackDetails, CurrentStudio } from '@/types';

const props = defineProps<{
    creditPack: CreditPackDetails;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: settings(studio.slug) },
        { title: trans('Credit packs'), href: index(studio.slug) },
        {
            title: props.creditPack.name,
            href: edit({
                studio: studio.slug,
                creditPack: props.creditPack.id,
            }),
        },
    ],
});
</script>

<template>
    <Head :title="trans('Edit :name', { name: creditPack.name })" />

    <div class="studios-credit-packs-edit max-w-xl p-4 md:p-6">
        <h1 class="heading-lg">
            {{ trans('Edit :name', { name: creditPack.name }) }}
        </h1>
        <p class="mt-1 copy-md text-muted-foreground">
            {{
                trans(
                    'Changes apply to new purchases. Credits already bought are kept.',
                )
            }}
        </p>

        <Form
            v-bind="
                CreditPackController.update.form({
                    studio: studio.slug,
                    creditPack: creditPack.id,
                })
            "
            class="mt-8 flex flex-col gap-6"
            v-slot="{ errors, processing }"
        >
            <CreditPackFields :credit-pack="creditPack" :errors="errors" />
            <div>
                <Button
                    :disabled="processing"
                    class="h-11 rounded-lg px-5 font-bold"
                >
                    {{ trans('Save credit pack') }}
                </Button>
            </div>
        </Form>
    </div>
</template>
