<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import MapaCatastro from '@/components/MapaCatastro.vue';
import { dashboard } from '@/routes';

const props = defineProps<{
    esAdmin: boolean
}>()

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
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                Mapa Catastral
            </h2>
            <!-- Badge que indica el modo -->
            <span
                v-if="esAdmin"
                class="rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800"
            >
                Modo Administrador
            </span>
        </div>

        <div class="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border p-2">
            <!-- Pasa el prop al componente -->
            <MapaCatastro :es-admin="esAdmin" />
        </div>
    </div>
</template>