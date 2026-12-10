<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import SiteLogo from '@/components/site/SiteLogo.vue';
import { Button } from '@/components/ui/button';
import { dashboard, home, login, register } from '@/routes';

const page = usePage();
</script>

<template>
    <header class="site-header border-b border-border bg-card">
        <a
            href="#main"
            class="sr-only rounded-md bg-card px-4 py-2 copy-sm font-bold focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-10"
        >
            {{ trans('Skip to content') }}
        </a>
        <div class="container">
            <div class="flex items-center justify-between gap-4 py-4">
                <Link
                    :href="home()"
                    :aria-label="trans(':name home', { name: page.props.name })"
                >
                    <SiteLogo hide-name-on-mobile />
                </Link>
                <nav
                    :aria-label="trans('Account')"
                    class="flex items-center gap-2"
                >
                    <Button
                        v-if="page.props.auth.user"
                        as-child
                        class="h-11 rounded-lg px-5 font-bold"
                    >
                        <Link :href="dashboard()">{{
                            trans('Dashboard')
                        }}</Link>
                    </Button>
                    <template v-else>
                        <Button
                            as-child
                            variant="ghost"
                            class="h-11 rounded-lg px-4 font-bold"
                        >
                            <Link :href="login()">{{ trans('Log in') }}</Link>
                        </Button>
                        <Button as-child class="h-11 rounded-lg px-5 font-bold">
                            <Link :href="register()">{{
                                trans('Get started')
                            }}</Link>
                        </Button>
                    </template>
                </nav>
            </div>
        </div>
    </header>
</template>
