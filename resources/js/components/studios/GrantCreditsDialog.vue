<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { ref } from 'vue';
import MemberCreditController from '@/actions/App/Http/Controllers/Credits/MemberCreditController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { StudioMember } from '@/types';

defineProps<{
    studioSlug: string;
    member: StudioMember;
    maxCredits: number;
}>();

const open = ref(false);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button
                variant="outline"
                size="sm"
                :aria-label="
                    trans('Give credits to :name', { name: member.name })
                "
            >
                {{ trans('Give credits') }}
            </Button>
        </DialogTrigger>
        <DialogContent class="studios-grant-credits-dialog">
            <Form
                v-bind="
                    MemberCreditController.store.form({
                        studio: studioSlug,
                        member: member.id,
                    })
                "
                class="flex flex-col gap-6"
                @success="open = false"
                v-slot="{ errors, processing }"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        trans('Give credits to :name', { name: member.name })
                    }}</DialogTitle>
                    <DialogDescription>
                        {{
                            trans(
                                'Each credit books one class. They have :count now.',
                                { count: String(member.credits) },
                            )
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label :for="`credits-amount-${member.id}`">{{
                        trans('Credits')
                    }}</Label>
                    <Input
                        :id="`credits-amount-${member.id}`"
                        name="amount"
                        type="number"
                        required
                        min="1"
                        :max="maxCredits"
                        :default-value="1"
                        :aria-invalid="!!errors.amount || undefined"
                    />
                    <InputError :message="errors.amount" />
                </div>

                <div class="grid gap-2">
                    <Label :for="`credits-note-${member.id}`">{{
                        trans('Note (optional)')
                    }}</Label>
                    <Input
                        :id="`credits-note-${member.id}`"
                        name="note"
                        maxlength="200"
                        :placeholder="trans('Welcome offer')"
                        :aria-invalid="!!errors.note || undefined"
                    />
                    <InputError :message="errors.note" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">
                            {{ trans('Cancel') }}
                        </Button>
                    </DialogClose>
                    <Button :disabled="processing">
                        {{ trans('Give credits') }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
