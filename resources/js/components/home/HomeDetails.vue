<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';

type Detail = {
    id: string;
    title: string;
    body: string;
};

const details: Detail[] = [
    {
        id: 'last-spot',
        title: trans('The last spot goes to one person'),
        body: trans(
            'Two people booking the final place at the same moment never both get it.',
        ),
    },
    {
        id: 'clocks',
        title: trans('Times that stay put'),
        body: trans(
            'A class at 18:30 is still at 18:30 after the clocks go forward or back.',
        ),
    },
    {
        id: 'credits',
        title: trans('Credits you can trace'),
        body: trans(
            'Every credit bought, spent, refunded or expired is recorded, so a balance always adds up.',
        ),
    },
];
</script>

<template>
    <section
        class="home-details border-t border-border bg-card py-section"
        aria-labelledby="home-details-heading"
    >
        <div class="container">
            <div class="row flex flex-wrap justify-between gap-y-10">
                <div class="w-full column lg:w-4/12">
                    <h2 id="home-details-heading" class="heading-lg">
                        {{ trans('Built for the awkward moments') }}
                    </h2>
                    <p class="mt-4 copy-lg text-muted-foreground">
                        {{
                            trans(
                                "The parts of booking that go wrong elsewhere are the parts we've tested hardest.",
                            )
                        }}
                    </p>
                </div>
                <div class="lg:ml-1/12 w-full column lg:w-7/12">
                    <dl class="flex flex-col divide-y divide-border">
                        <div
                            v-for="detail in details"
                            :key="detail.id"
                            class="py-6 first:pt-0 last:pb-0"
                        >
                            <dt class="heading-sm">{{ detail.title }}</dt>
                            <dd class="mt-2 copy-md text-muted-foreground">
                                {{ detail.body }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </section>
</template>
