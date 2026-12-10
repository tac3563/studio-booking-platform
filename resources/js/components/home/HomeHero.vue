<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import HomeExampleTimetable from '@/components/home/HomeExampleTimetable.vue';
import { Button } from '@/components/ui/button';
import { register } from '@/routes';
</script>

<template>
    <section class="home-hero py-section" aria-labelledby="home-hero-heading">
        <div class="container">
            <div class="row flex flex-wrap items-center gap-y-12">
                <div class="w-full column lg:w-6/12">
                    <p class="copy-label text-primary">
                        {{ trans('For yoga, pilates, climbing and gyms') }}
                    </p>
                    <h1 id="home-hero-heading" class="mt-4 heading-xl">
                        {{
                            trans(
                                "Your studio's timetable, bookings and credits in one place",
                            )
                        }}
                    </h1>
                    <p class="mt-6 max-w-measure copy-lg text-muted-foreground">
                        {{
                            trans(
                                'Members book with credits, instructors take the register, and you see how the week is going, without the spreadsheets.',
                            )
                        }}
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Button as-child class="h-11 rounded-lg px-5 font-bold">
                            <Link :href="register()">{{
                                trans('Create your studio')
                            }}</Link>
                        </Button>
                        <Button
                            as-child
                            variant="outline"
                            class="h-11 rounded-lg border-border-strong px-5 font-bold"
                        >
                            <a href="#how-it-works">{{
                                trans('See how booking works')
                            }}</a>
                        </Button>
                    </div>
                </div>
                <div class="w-full column lg:w-6/12">
                    <HomeExampleTimetable />
                </div>
            </div>
        </div>
    </section>
</template>
