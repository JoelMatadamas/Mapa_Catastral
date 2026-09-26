<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

import markerIcon from 'leaflet/dist/images/marker-icon.png'
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png'
import markerShadow from 'leaflet/dist/images/marker-shadow.png'

delete (L.Icon.Default.prototype as any)._getIconUrl
L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
})

let mapa: L.Map | null = null

// Estilos por tipo de elemento
const estilos = {
    limite: {
        color: '#1d4ed8',
        weight: 3,
        opacity: 1,
        fillColor: '#93c5fd',
        fillOpacity: 0.15,
    },
    edificio: {
        color: '#92400e',
        weight: 1,
        opacity: 0.8,
        fillColor: '#fcd34d',
        fillOpacity: 0.4,
    },
    zona: {
        color: '#166534',
        weight: 1,
        opacity: 0.8,
        fillColor: '#86efac',
        fillOpacity: 0.3,
    },
    calle: {
        color: '#374151',
        weight: 1.5,
        opacity: 0.8,
    },
    rio: {
        color: '#1d4ed8',
        weight: 1.5,
        opacity: 0.7,
    },
    default: {
        color: '#6b7280',
        weight: 1,
        opacity: 0.5,
    },
}

// Determina el estilo según propiedades del feature
const getEstilo = (feature: any) => {
    const p = feature.properties

    // Límite del municipio
    if (p?.boundary === 'administrative') return estilos.limite

    // Edificios
    if (p?.building === 'yes') return estilos.edificio

    // Zonas (industrial, farmland, etc)
    if (p?.landuse) return estilos.zona

    // Calles
    if (p?.highway) return estilos.calle

    // Ríos/arroyos
    if (p?.waterway) return estilos.rio

    return estilos.default
}

// Genera contenido del popup
const getPopup = (feature: any): string | null => {
    const p = feature.properties
    if (!p) return null

    // Límite del municipio
    if (p.boundary === 'administrative') {
        return `
            <div class="text-sm">
                <p class="font-bold text-base">${p.name ?? 'Municipio'}</p>
                <p><b>ID INEGI:</b> ${p['INEGI:MUNID'] ?? 'N/A'}</p>
                <p><b>Fuente:</b> ${p.source ?? 'N/A'}</p>
            </div>
        `
    }

    // Calles
    if (p.highway) {
        return `
            <div class="text-sm">
                <p class="font-bold">${p.name ?? 'Calle sin nombre'}</p>
                <p><b>Tipo:</b> ${p.highway}</p>
            </div>
        `
    }

    // Edificios
    if (p.building) {
        return `
            <div class="text-sm">
                <p class="font-bold">${p.name ?? 'Edificio'}</p>
                ${p.shop ? `<p><b>Tipo:</b> ${p.shop}</p>` : ''}
            </div>
        `
    }

    // Ríos
    if (p.waterway) {
        return `
            <div class="text-sm">
                <p class="font-bold">${p.name ?? 'Cuerpo de agua'}</p>
                <p><b>Tipo:</b> ${p.waterway}</p>
            </div>
        `
    }

    return null
}

onMounted(async () => {
    mapa = L.map('mapa-catastro').setView([17.2235, -96.8237], 14)

    // Capa base OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(mapa)

    try {
        const response = await fetch('/geojson/Mapa_Completo.geojson')
        const data = await response.json()

        const capaGeojson = L.geoJSON(data, {
            style: getEstilo,
            onEachFeature: (feature, layer) => {
                const popup = getPopup(feature)
                if (popup) {
                    layer.bindPopup(popup)
                }
            },
        }).addTo(mapa!)

        // Zoom automático al municipio
        mapa!.fitBounds(capaGeojson.getBounds(), {
            padding: [30, 30],
        })

    } catch (error) {
        console.error('Error cargando GeoJSON:', error)
    }
})

onUnmounted(() => {
    if (mapa) {
        mapa.remove()
        mapa = null
    }
})
</script>

<template>
    <div id="mapa-catastro" class="w-full rounded-xl" style="height: 500px; z-index: 0;" />
</template>