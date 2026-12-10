<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import HomeCallToAction from '@/components/home/HomeCallToAction.vue';
import HomeDetails from '@/components/home/HomeDetails.vue';
import HomeHero from '@/components/home/HomeHero.vue';
import HomeRoles from '@/components/home/HomeRoles.vue';
import HomeSteps from '@/components/home/HomeSteps.vue';
</script>

<template>
    <Head :title="trans('Class booking for small studios')" />
    <div class="home">
        <HomeHero />
        <HomeRoles />
        <HomeSteps />
        <HomeDetails />
        <HomeCallToAction />
    </div>
</template>
