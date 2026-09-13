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

onMounted(async () => {
    // Inicializa el mapa (coordenadas temporales, se ajustan automáticamente)
    mapa = L.map('mapa-catastro').setView([17.0732, -96.7266], 12)

    // Capa base OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(mapa)

    try {
        // Carga el GeoJSON
        const response = await fetch('/geojson/Mapa_Completo.geojson')
        const data = await response.json()

        // Dibuja el GeoJSON en el mapa
        const capaGeojson = L.geoJSON(data, {
            // Estilo del límite del municipio
            style: (feature) => {
                // Si es polígono (límite del municipio)
                if (feature?.geometry.type === 'Polygon' ||
                    feature?.geometry.type === 'MultiPolygon') {
                    return {
                        color: '#1d4ed8',       // Borde azul
                        weight: 3,              // Grosor del borde
                        opacity: 1,
                        fillColor: '#93c5fd',   // Relleno azul claro
                        fillOpacity: 0.2,       // Transparencia del relleno
                    }
                }

                // Si es línea (calles/vectores)
                return {
                    color: '#6b7280',   // Gris para calles
                    weight: 1,
                    opacity: 0.7,
                }
            },

            // Popup al hacer click en cualquier elemento
            onEachFeature: (feature, layer) => {
                if (feature.properties) {
                    const props = feature.properties
                    const contenido = Object.entries(props)
                        .filter(([, v]) => v !== null)
                        .map(([k, v]) => `<b>${k}:</b> ${v}`)
                        .join('<br>')

                    if (contenido) {
                        layer.bindPopup(contenido)
                    }
                }
            },
        }).addTo(mapa)

        // Ajusta el zoom automáticamente al municipio
        mapa.fitBounds(capaGeojson.getBounds(), {
            padding: [20, 20]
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