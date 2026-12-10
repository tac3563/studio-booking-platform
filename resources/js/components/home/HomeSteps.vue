<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';

type Step = {
    id: string;
    title: string;
    body: string;
};

const steps: Step[] = [
    {
        id: 'buy',
        title: trans('Buy a credit pack'),
        body: trans(
            'Packs of 1, 5 or 10 credits, paid through Stripe. A drop-in is just a one-credit pack.',
        ),
    },
    {
        id: 'book',
        title: trans('Book a class'),
        body: trans(
            "Each class costs one credit. If it's full, join the waitlist and you'll be booked when a spot opens.",
        ),
    },
    {
        id: 'cancel',
        title: trans('Change of plans'),
        body: trans(
            "Cancel before the studio's cut-off and the credit comes back. After it, the studio keeps it.",
        ),
    },
];
</script>

<template>
    <section
        id="how-it-works"
        class="home-steps py-section"
        aria-labelledby="home-steps-heading"
    >
        <div class="container">
            <h2 id="home-steps-heading" class="max-w-measure heading-lg">
                {{ trans('How booking works') }}
            </h2>
            <ol class="row mt-10 flex flex-wrap gap-y-column">
                <li
                    v-for="(step, index) in steps"
                    :key="step.id"
                    class="w-full column md:w-4/12"
                >
                    <span
                        class="flex size-11 items-center justify-center rounded-full border border-border-strong bg-card heading-sm tabular-nums"
                        aria-hidden="true"
                    >
                        {{ index + 1 }}
                    </span>
                    <h3 class="mt-5 heading-sm">{{ step.title }}</h3>
                    <p class="mt-2 max-w-measure copy-md text-muted-foreground">
                        {{ step.body }}
                    </p>
                </li>
            </ol>
        </div>
    </section>
</template>
