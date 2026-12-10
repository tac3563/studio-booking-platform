<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import GrantCreditsDialog from '@/components/studios/GrantCreditsDialog.vue';
import InviteInstructorForm from '@/components/studios/InviteInstructorForm.vue';
import PendingInvitations from '@/components/studios/PendingInvitations.vue';
import { dashboard } from '@/routes';
import { index } from '@/routes/studios/members';
import { edit } from '@/routes/studios/settings';
import type {
    CurrentStudio,
    PendingStaffInvitation,
    StudioMember,
} from '@/types';

defineProps<{
    members: StudioMember[];
    invitations: PendingStaffInvitation[];
    invitationLifetimeDays: number;
    maxGrantedCredits: number;
}>();

// Only rendered on /s/ routes, where SetCurrentStudio has set the studio.
const studio = usePage<{ currentStudio: CurrentStudio }>().props.currentStudio;

setLayoutProps({
    breadcrumbs: [
        { title: trans('Dashboard'), href: dashboard() },
        { title: studio.name, href: edit(studio.slug) },
        { title: trans('Members'), href: index(studio.slug) },
    ],
});
</script>

<template>
    <Head :title="trans(':name members', { name: studio.name })" />

    <div class="studios-members p-4 md:p-6">
        <h1 class="heading-lg">{{ trans('Members') }}</h1>
        <p class="mt-1 copy-md text-muted-foreground">
            {{
                trans('Everyone in :name, and their role.', {
                    name: studio.name,
                })
            }}
        </p>

        <InviteInstructorForm
            class="mt-8 max-w-2xl"
            :studio-slug="studio.slug"
            :lifetime-days="invitationLifetimeDays"
        />

        <PendingInvitations class="mt-8 max-w-2xl" :invitations="invitations" />

        <div
            class="mt-8 overflow-x-auto rounded-xl border border-border bg-card"
        >
            <table class="w-full text-left copy-sm">
                <caption class="sr-only">
                    {{ trans(':name members', { name: studio.name }) }}
                </caption>
                <thead class="border-b border-border text-muted-foreground">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-bold">
                            {{ trans('Name') }}
                        </th>
                        <th scope="col" class="px-5 py-3 font-bold">
                            {{ trans('Email') }}
                        </th>
                        <th scope="col" class="px-5 py-3 font-bold">
                            {{ trans('Role') }}
                        </th>
                        <th scope="col" class="px-5 py-3 font-bold">
                            {{ trans('Joined') }}
                        </th>
                        <th scope="col" class="px-5 py-3 font-bold">
                            {{ trans('Credits') }}
                        </th>
                        <th scope="col" class="px-5 py-3">
                            <span class="sr-only">{{ trans('Actions') }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="member in members" :key="member.id">
                        <th scope="row" class="px-5 py-3 font-bold">
                            {{ member.name }}
                        </th>
                        <td class="px-5 py-3 text-muted-foreground">
                            {{ member.email }}
                        </td>
                        <td class="px-5 py-3">{{ member.roleLabel }}</td>
                        <td
                            class="px-5 py-3 text-muted-foreground tabular-nums"
                        >
                            {{ member.joinedAt }}
                        </td>
                        <td class="px-5 py-3 tabular-nums">
                            {{ member.credits }}
                        </td>
                        <td class="px-5 py-3 text-right">
                            <GrantCreditsDialog
                                :studio-slug="studio.slug"
                                :member="member"
                                :max-credits="maxGrantedCredits"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
