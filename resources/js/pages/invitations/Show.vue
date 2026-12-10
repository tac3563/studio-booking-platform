<script setup lang="ts">
import { Form, Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { dashboard, login, logout, register } from '@/routes';
import type { StaffInvitationDetails } from '@/types';

const props = defineProps<{
    invitation: StaffInvitationDetails;
    emailMatches: boolean;
    acceptUrl: string;
}>();

const page = usePage();

setLayoutProps({
    title: trans('Join :studio', { studio: props.invitation.studioName }),
    description: props.invitation.invitedBy
        ? trans(':name invited you to teach at :studio.', {
              name: props.invitation.invitedBy,
              studio: props.invitation.studioName,
          })
        : trans("You've been invited to teach at :studio.", {
              studio: props.invitation.studioName,
          }),
});
</script>

<template>
    <Head :title="trans('Join :studio', { studio: invitation.studioName })" />

    <div class="invitations-show flex flex-col gap-6 text-center">
        <template v-if="invitation.status === 'accepted'">
            <p class="copy-md text-muted-foreground">
                {{ trans('This invitation has already been accepted.') }}
            </p>
            <Button
                v-if="page.props.auth.user"
                as-child
                class="h-11 w-full rounded-lg font-bold"
            >
                <Link :href="dashboard()">{{
                    trans('Go to your dashboard')
                }}</Link>
            </Button>
        </template>

        <p
            v-else-if="invitation.status === 'expired'"
            class="copy-md text-muted-foreground"
        >
            {{
                trans(
                    'This invitation has expired. Ask the studio to send a new one.',
                )
            }}
        </p>

        <template v-else-if="!page.props.auth.user">
            <p class="copy-md text-muted-foreground">
                {{
                    trans(
                        'Log in or create an account with :email to accept.',
                        { email: invitation.email },
                    )
                }}
            </p>
            <div class="flex flex-col gap-3">
                <Button as-child class="h-11 w-full rounded-lg font-bold">
                    <Link :href="register()">{{
                        trans('Create an account')
                    }}</Link>
                </Button>
                <Button
                    as-child
                    variant="outline"
                    class="h-11 w-full rounded-lg font-bold"
                >
                    <Link :href="login()">{{ trans('Log in') }}</Link>
                </Button>
            </div>
        </template>

        <template v-else-if="!emailMatches">
            <p class="copy-md text-muted-foreground">
                {{
                    trans(
                        "This invitation is for :email, but you're logged in as :current.",
                        {
                            email: invitation.email,
                            current: page.props.auth.user.email,
                        },
                    )
                }}
            </p>
            <Button
                as-child
                variant="outline"
                class="h-11 w-full rounded-lg font-bold"
            >
                <Link :href="logout()" method="post" as="button">{{
                    trans('Log out and switch account')
                }}</Link>
            </Button>
        </template>

        <Form
            v-else
            :action="acceptUrl"
            method="post"
            class="flex flex-col gap-3"
            v-slot="{ errors, processing }"
        >
            <InputError :message="errors.invitation" />
            <Button
                :disabled="processing"
                class="h-11 w-full rounded-lg font-bold"
            >
                {{ trans('Accept and join') }}
            </Button>
        </Form>
    </div>
</template>
