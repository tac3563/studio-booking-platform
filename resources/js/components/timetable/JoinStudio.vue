<script setup lang="ts">
import { Form, Link, usePage } from '@inertiajs/vue3';
import { trans, transChoice } from 'laravel-vue-i18n';
import StudioMembershipController from '@/actions/App/Http/Controllers/Studios/StudioMembershipController';
import { Button } from '@/components/ui/button';
import { login, register } from '@/routes';
import { index as creditHistory } from '@/routes/studios/credits';

defineProps<{
    studioSlug: string;
    studioName: string;
    isMember: boolean;
    credits: number | null;
}>();

const page = usePage();
</script>

<template>
    <section
        class="timetable-join-studio rounded-xl border border-border bg-card p-5"
        aria-labelledby="join-studio-heading"
    >
        <h2 id="join-studio-heading" class="heading-xs">
            {{
                isMember
                    ? trans("You're a member of :name", { name: studioName })
                    : trans('Join :name', { name: studioName })
            }}
        </h2>
        <p v-if="isMember" class="mt-1 copy-sm text-muted-foreground">
            {{
                transChoice(
                    'You have :count credit. Each one books a class.|You have :count credits. Each one books a class.',
                    credits ?? 0,
                    { count: String(credits ?? 0) },
                )
            }}
            <Link
                :href="creditHistory(studioSlug)"
                class="font-bold text-primary underline underline-offset-4"
                >{{ trans('See your credits') }}</Link
            >
        </p>
        <p v-else class="mt-1 copy-sm text-muted-foreground">
            {{ trans('Members can book classes with their credits.') }}
        </p>

        <Form
            v-if="!isMember && page.props.auth.user"
            v-bind="StudioMembershipController.store.form(studioSlug)"
            class="mt-4"
            v-slot="{ processing }"
        >
            <Button
                :disabled="processing"
                class="h-9 rounded-lg px-4 font-bold"
            >
                {{ trans('Join studio') }}
            </Button>
        </Form>

        <div v-else-if="!isMember" class="mt-4 flex flex-wrap gap-2">
            <Button as-child class="h-9 rounded-lg px-4 font-bold">
                <Link :href="register()">{{ trans('Create an account') }}</Link>
            </Button>
            <Button as-child variant="outline" class="h-9 rounded-lg px-4">
                <Link :href="login()">{{ trans('Log in') }}</Link>
            </Button>
        </div>
    </section>
</template>
