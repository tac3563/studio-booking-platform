<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import DemoLoginController from '@/actions/App/Http/Controllers/Demo/DemoLoginController';
import { Button } from '@/components/ui/button';

const roles = [
    {
        role: 'owner',
        label: trans('Studio owner'),
        hint: trans('Overview, timetable, members'),
    },
    {
        role: 'instructor',
        label: trans('Instructor'),
        hint: trans('Your classes and registers'),
    },
    {
        role: 'member',
        label: trans('Member'),
        hint: trans('Book classes, buy credits'),
    },
] as const;
</script>

<template>
    <section
        class="demo-logins mt-8 rounded-xl border border-dashed border-border-strong p-4"
        aria-labelledby="demo-logins-heading"
    >
        <h2 id="demo-logins-heading" class="copy-sm font-bold">
            {{ trans('Exploring the demo?') }}
        </h2>
        <p class="mt-1 copy-xs text-muted-foreground">
            {{
                trans(
                    'Sign in as one of Harbour Yoga’s demo accounts. No password needed.',
                )
            }}
        </p>
        <ul class="mt-3 flex flex-col gap-2">
            <li v-for="option in roles" :key="option.role">
                <Form v-bind="DemoLoginController.store.form(option.role)">
                    <Button
                        variant="outline"
                        class="h-auto w-full justify-between gap-3 py-2 text-left"
                        :aria-label="
                            trans('Sign in as the demo :role', {
                                role: option.label,
                            })
                        "
                    >
                        <span class="copy-sm font-bold">{{
                            option.label
                        }}</span>
                        <span class="copy-xs text-muted-foreground">{{
                            option.hint
                        }}</span>
                    </Button>
                </Form>
            </li>
        </ul>
    </section>
</template>
