<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

import markerIcon from 'leaflet/dist/images/marker-icon.png'
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png'
import markerShadow from 'leaflet/dist/images/marker-shadow.png'

const props = defineProps<{
    esAdmin: boolean
}>()

delete (L.Icon.Default.prototype as any)._getIconUrl
L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
})

let mapa: L.Map | null = null

const cargarScript = (src: string): Promise<void> => {
    return new Promise((resolve, reject) => {
        // Si ya está cargado, no lo carga de nuevo
        if (document.querySelector(`script[src="${src}"]`)) {
            resolve()
            return
        }

        const script = document.createElement('script')
        script.src = src
        script.onload = () => resolve()
        script.onerror = () => reject(new Error(`Error cargando: ${src}`))
        document.head.appendChild(script)
    })
}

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
    terreno: {
        color: '#b45309',
        weight: 2,
        opacity: 1,
        fillColor: '#fbbf24',
        fillOpacity: 0.4,
    },
}


// ─── PALETA DE TERRENOS ← AQUÍ VA ─────────────────────
const paletaTerrenos = [
    { color: '#b45309', fill: '#fbbf24' }, // Naranja
    { color: '#065f46', fill: '#34d399' }, // Verde
    { color: '#1e40af', fill: '#60a5fa' }, // Azul
    { color: '#7c3aed', fill: '#a78bfa' }, // Morado
    { color: '#9f1239', fill: '#fb7185' }, // Rojo
    { color: '#0e7490', fill: '#22d3ee' }, // Cian
    { color: '#92400e', fill: '#fcd34d' }, // Amarillo
    { color: '#3730a3', fill: '#818cf8' }, // Índigo
]

let contadorTerrenos = 0

const getEstiloTerreno = () => {
    const paleta = paletaTerrenos[contadorTerrenos % paletaTerrenos.length]
    contadorTerrenos++
    return {
        color: paleta.color,
        weight: 2,
        opacity: 1,
        fillColor: paleta.fill,
        fillOpacity: 0.45,
    }
}

// ─── HELPER PUNTO EN POLÍGONO ← AQUÍ TAMBIÉN VA ───────
const isPointInPolygon = (punto: L.LatLng, poligono: L.LatLng[]): boolean => {
    let dentro = false
    const x = punto.lat
    const y = punto.lng
    for (let i = 0, j = poligono.length - 1; i < poligono.length; j = i++) {
        const xi = poligono[i].lat, yi = poligono[i].lng
        const xj = poligono[j].lat, yj = poligono[j].lng
        const intersecta = ((yi > y) !== (yj > y)) &&
            (x < (xj - xi) * (y - yi) / (yj - yi) + xi)
        if (intersecta) dentro = !dentro
    }
    return dentro
}

const getEstilo = (feature: any) => {
    const p = feature.properties
    if (p?.boundary === 'administrative') return estilos.limite
    if (p?.building === 'yes') return estilos.edificio
    if (p?.landuse) return estilos.zona
    if (p?.highway) return estilos.calle
    if (p?.waterway) return estilos.rio
    return estilos.default
}


const getPopup = (feature: any): string | null => {
    const p = feature.properties
    if (!p) return null
    if (p.boundary === 'administrative') {
        return `<div class="text-sm">
            <p class="font-bold text-base">${p.name ?? 'Municipio'}</p>
            <p><b>ID INEGI:</b> ${p['INEGI:MUNID'] ?? 'N/A'}</p>
        </div>`
    }
    if (p.highway) {
        return `<div class="text-sm">
            <p class="font-bold">${p.name ?? 'Calle sin nombre'}</p>
            <p><b>Tipo:</b> ${p.highway}</p>
        </div>`
    }
    if (p.building) {
        return `<div class="text-sm">
            <p class="font-bold">${p.name ?? 'Edificio'}</p>
            ${p.shop ? `<p><b>Tipo:</b> ${p.shop}</p>` : ''}
        </div>`
    }
    if (p.waterway) {
        return `<div class="text-sm">
            <p class="font-bold">${p.name ?? 'Cuerpo de agua'}</p>
            <p><b>Tipo:</b> ${p.waterway}</p>
        </div>`
    }
    return null
}

const iniciarModoAdmin = () => {
    if (!mapa) return

    if (!(L as any).Control?.Draw) {
        console.error('Leaflet Draw no está cargado')
        return
    }

    // Configuración COMPLETA del idioma (todos los campos requeridos)
    ;(L as any).drawLocal = {
        draw: {
            toolbar: {
                actions: { title: 'Cancelar dibujo', text: 'Cancelar' },
                finish: { title: 'Finalizar dibujo', text: 'Finalizar' },
                undo: { title: 'Eliminar último punto dibujado', text: 'Eliminar último punto' },
                buttons: {
                    polyline: 'Dibujar línea',
                    polygon: 'Dibujar terreno',
                    rectangle: 'Dibujar rectángulo',
                    circle: 'Dibujar círculo',
                    marker: 'Agregar marcador',
                    circlemarker: 'Agregar marcador circular',
                },
            },
            handlers: {
                circle: {
                    tooltip: { start: 'Click y arrastra para dibujar un círculo.' },
                    radius: 'Radio',
                },
                circlemarker: {
                    tooltip: { start: 'Click en el mapa para colocar un marcador circular.' },
                },
                marker: {
                    tooltip: { start: 'Click en el mapa para colocar un marcador.' },
                },
                polygon: {
                    error: '<strong>Error:</strong> los bordes del terreno no pueden cruzarse.',
                    tooltip: {
                        start: 'Click para comenzar a dibujar el terreno.',
                        cont: 'Click para continuar dibujando.',
                        end: 'Click en el primer punto para cerrar el terreno.',
                    },
                },
                polyline: {
                    error: '<strong>Error:</strong> los bordes no pueden cruzarse.',
                    tooltip: {
                        start: 'Click para comenzar a dibujar una línea.',
                        cont: 'Click para continuar dibujando.',
                        end: 'Click en el último punto para finalizar la línea.',
                    },
                },
                rectangle: {
                    tooltip: { start: 'Click y arrastra para dibujar un rectángulo.' },
                },
                simpleshape: {
                    tooltip: { end: 'Suelta el mouse para finalizar el dibujo.' },
                },
            },
        },
        edit: {
            toolbar: {
                actions: {
                    save: { title: 'Guardar cambios', text: 'Guardar' },
                    cancel: { title: 'Cancelar edición sin guardar', text: 'Cancelar' },
                    clearAll: { title: 'Eliminar todos los terrenos', text: 'Eliminar todo' },
                },
                buttons: {
                    edit: 'Editar terrenos',
                    editDisabled: 'Sin terrenos que editar',
                    remove: 'Eliminar terreno',
                    removeDisabled: 'Sin terrenos que eliminar',
                },
            },
            handlers: {
                edit: {
                    tooltip: {
                        text: 'Arrastra los puntos o marcadores para editar.',
                        subtext: 'Click en Cancelar para deshacer los cambios.',
                    },
                },
                remove: {
                    tooltip: {
                        text: 'Click en un terreno para eliminarlo.',
                    },
                },
            },
        },
    }

    const terrenosLayer = new L.FeatureGroup()
    mapa.addLayer(terrenosLayer)

    const drawControl = new (L as any).Control.Draw({
        position: 'topright',
        draw: {
            polygon: {
                allowIntersection: false,
                showArea: true,
                showLength: true,
                metric: true,
                feet: false,
                shapeOptions: estilos.terreno,
            },
            polyline: false,
            rectangle: false,
            circle: false,
            circlemarker: false,
            marker: false,
        },
        edit: {
            featureGroup: terrenosLayer,
            remove: true,
        },
    })

    mapa.addControl(drawControl)

    mapa.on((L as any).Draw.Event.CREATED, (e: any) => {
    const layer = e.layer
    const nuevosLatlngs = layer.getLatLngs()[0]

    // Verifica si intersecta con algún terreno existente
    let intersecta = false
    terrenosLayer.eachLayer((terrenoExistente: any) => {
        if (intersecta) return

        const latlngsExistente = terrenoExistente.getLatLngs()[0]

        // Verifica si algún punto del nuevo polígono está dentro del existente
        nuevosLatlngs.forEach((punto: L.LatLng) => {
            if (isPointInPolygon(punto, latlngsExistente)) {
                intersecta = true
            }
        })

        // Verifica al revés (existente dentro del nuevo)
        latlngsExistente.forEach((punto: L.LatLng) => {
            if (isPointInPolygon(punto, nuevosLatlngs)) {
                intersecta = true
            }
        })
    })

    if (intersecta) {
        mapa!.closePopup()
        // Muestra advertencia temporal
        const advertencia = L.popup()
            .setLatLng(layer.getBounds().getCenter())
            .setContent(`
                <div style="color:#dc2626;font-weight:bold;text-align:center">
                    ⚠️ El terreno se superpone<br>con uno ya existente
                </div>
            `)
            .openOn(mapa!)

        setTimeout(() => mapa!.closePopup(), 3000)
        return // No agrega el terreno
    }

    // Asigna color único al terreno
    const estiloUnico = getEstiloTerreno()
    layer.setStyle(estiloUnico)

    const latlngs = layer.getLatLngs()[0]
    const area = (L as any).GeometryUtil?.geodesicArea(latlngs) ?? 0
    const areaFormateada = area > 10000
        ? `${(area / 10000).toFixed(2)} ha`
        : `${area.toFixed(2)} m²`

    terrenosLayer.addLayer(layer)
    console.log('GeoJSON terreno:', JSON.stringify(layer.toGeoJSON()))

    layer.bindPopup(`
        <div style="min-width:150px">
            <p style="font-weight:bold;margin-bottom:4px">Nuevo Terreno</p>
            <p><b>Área:</b> ${areaFormateada}</p>
            <p style="color:#6b7280;font-size:12px">Pendiente de registrar</p>
        </div>
    `).openPopup()
})

    mapa.on((L as any).Draw.Event.EDITED, (e: any) => {
        console.log('Editado:', e.layers.toGeoJSON())
    })

    mapa.on((L as any).Draw.Event.DELETED, (e: any) => {
        console.log('Eliminado:', e.layers.toGeoJSON())
    })
}


onMounted(async () => {
    // ← Expone L globalmente ANTES de cargar leaflet-draw
    ;(window as any).L = L

    // ← Carga leaflet-draw dinámicamente (ya con L disponible)
    await cargarScript(
        'https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js'
    )

    mapa = L.map('mapa-catastro').setView([17.2235, -96.8237], 14)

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
                if (popup) layer.bindPopup(popup)
            },
        }).addTo(mapa!)

        mapa!.fitBounds(capaGeojson.getBounds(), { padding: [30, 30] })


        // Capa base OSM
const capaOSM = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors',
    maxZoom: 19,
})

// Capa satelital (Google Satellite)
const capaSatelital = L.tileLayer(
    'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
    {
        attribution: '© Google Maps',
        maxZoom: 21,
    }
)

// Capa híbrida (satelital + calles)
const capaHibrida = L.tileLayer(
    'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
    {
        attribution: '© Google Maps',
        maxZoom: 21,
    }
)

// Agrega OSM por defecto
capaOSM.addTo(mapa!)

// Control para cambiar capas
L.control.layers(
    {
        '🗺️ Mapa': capaOSM,
        '🛰️ Satélite': capaSatelital,
        '🛰️ Híbrido': capaHibrida,
    },
    {},
    { position: 'topleft', collapsed: false }
).addTo(mapa!)

        if (props.esAdmin) {
            iniciarModoAdmin()
        }

    } catch (error) {
        console.error('Error:', error)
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
    <div class="flex flex-col gap-2">
        <div
            v-if="esAdmin"
            class="rounded-lg bg-blue-50 px-4 py-2 text-sm text-blue-800 dark:bg-blue-900 dark:text-blue-200"
        >
             <b>Modo Admin:</b> Usa el panel derecho para dibujar terrenos.
            Click para colocar puntos, doble click o click en el primer punto para cerrar.
        </div>

        <div id="mapa-catastro" class="w-full rounded-xl" style="height: 550px; z-index: 0;" />
    </div>
</template>