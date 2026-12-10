<script setup lang="ts">
import { trans } from 'laravel-vue-i18n';
import SiteLogo from '@/components/site/SiteLogo.vue';
</script>

<template>
    <footer class="site-footer border-t border-border bg-card">
        <div class="container">
            <div
                class="flex flex-col gap-4 py-8 md:flex-row md:items-center md:justify-between"
            >
                <SiteLogo />
                <p class="copy-sm text-muted-foreground">
                    {{
                        trans(
                            'A portfolio project built with Laravel, Vue and Inertia.',
                        )
                    }}
                    <a
                        href="https://github.com/tac3563/studio-booking-platform"
                        class="font-bold text-primary underline underline-offset-4 hover:text-primary-hover"
                        >{{ trans('Read the code on GitHub') }}</a
                    >
                </p>
            </div>
        </div>
    </footer>
</template>
