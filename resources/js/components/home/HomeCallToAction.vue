<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { Button } from '@/components/ui/button';
import { login, register } from '@/routes';
</script>

<template>
    <section
        class="home-call-to-action py-section"
        aria-labelledby="home-call-to-action-heading"
    >
        <div class="container">
            <div
                class="rounded-xl bg-sage-900 px-6 py-12 text-center text-sage-50 md:px-12 md:py-16 dark:bg-sage-800"
            >
                <h2
                    id="home-call-to-action-heading"
                    class="mx-auto max-w-measure heading-lg"
                >
                    {{ trans('Ready to fill your classes?') }}
                </h2>
                <p class="mx-auto mt-4 max-w-measure copy-lg text-sage-300">
                    {{
                        trans(
                            'Set up your studio, add a timetable and take your first booking today.',
                        )
                    }}
                </p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <Button
                        as-child
                        class="h-11 rounded-lg bg-teal-200 px-5 font-bold text-sage-950 hover:bg-teal-50"
                    >
                        <Link :href="register()">{{
                            trans('Create your studio')
                        }}</Link>
                    </Button>
                    <Button
                        as-child
                        variant="outline"
                        class="h-11 rounded-lg border-sage-700 bg-transparent px-5 font-bold text-sage-50 hover:bg-sage-800 hover:text-sage-50 dark:bg-transparent"
                    >
                        <Link :href="login()">{{ trans('Log in') }}</Link>
                    </Button>
                </div>
            </div>
        </div>
    </section>
</template>
