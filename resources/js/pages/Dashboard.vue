<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import MapaCatastro from '@/components/MapaCatastro.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">

        <!-- Título -->
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                Mapa Catastral
            </h2>
        </div>

        <!-- Mapa -->
        <div class="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border p-2">
            <MapaCatastro />
        </div>

    </div>
</template>