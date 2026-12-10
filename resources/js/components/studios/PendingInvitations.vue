<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';
import type { PendingStaffInvitation } from '@/types';

defineProps<{
    invitations: PendingStaffInvitation[];
}>();
</script>

<template>
    <section
        class="studios-pending-invitations"
        aria-labelledby="pending-invitations-heading"
    >
        <h2 id="pending-invitations-heading" class="heading-sm">
            {{ trans('Pending invitations') }}
        </h2>
        <p
            v-if="invitations.length === 0"
            class="mt-2 copy-sm text-muted-foreground"
        >
            {{ trans('No one is waiting to join.') }}
        </p>
        <ul
            v-else
            class="mt-3 divide-y divide-border rounded-xl border border-border bg-card"
        >
            <li
                v-for="invitation in invitations"
                :key="invitation.id"
                class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-5 py-3"
            >
                <div class="min-w-0">
                    <p class="copy-sm font-bold break-all">
                        {{ invitation.email }}
                    </p>
                    <p
                        v-if="invitation.invitedBy"
                        class="copy-xs text-muted-foreground"
                    >
                        {{
                            trans('Invited by :name', {
                                name: invitation.invitedBy,
                            })
                        }}
                    </p>
                </div>
                <p
                    class="copy-xs font-bold tabular-nums"
                    :class="
                        invitation.expired
                            ? 'text-warning-foreground'
                            : 'text-muted-foreground'
                    "
                >
                    {{
                        invitation.expired
                            ? trans('Expired :date, invite again to resend', {
                                  date: invitation.expiresAt,
                              })
                            : trans('Expires :date', {
                                  date: invitation.expiresAt,
                              })
                    }}
                </p>
            </li>
        </ul>
    </section>
</template>
