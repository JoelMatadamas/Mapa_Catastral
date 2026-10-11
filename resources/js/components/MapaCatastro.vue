<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

import markerIcon from 'leaflet/dist/images/marker-icon.png'
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png'
import markerShadow from 'leaflet/dist/images/marker-shadow.png'

// ─── PROPS ─────────────────────────────────────────────
const props = defineProps<{
    esAdmin: boolean
}>()

// ─── FIX ICONOS LEAFLET ────────────────────────────────
delete (L.Icon.Default.prototype as any)._getIconUrl
L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
})

// ─── VARIABLES GLOBALES ────────────────────────────────
let mapa: L.Map | null = null
let limiteMunicipio: L.LatLng[] | null = null
let terrenosLayerRef: L.FeatureGroup | null = null

// ─── ESTILOS GEOJSON ───────────────────────────────────
const estilos: Record<string, any> = {
    limite: {
        color: '#1d4ed8', weight: 3, opacity: 1,
        fillColor: '#93c5fd', fillOpacity: 0.15,
    },
    edificio: {
        color: '#92400e', weight: 1, opacity: 0.8,
        fillColor: '#fcd34d', fillOpacity: 0.4,
    },
    zona: {
        color: '#166534', weight: 1, opacity: 0.8,
        fillColor: '#86efac', fillOpacity: 0.3,
    },
    calle:   { color: '#374151', weight: 1.5, opacity: 0.8 },
    rio:     { color: '#1d4ed8', weight: 1.5, opacity: 0.7 },
    default: { color: '#6b7280', weight: 1,   opacity: 0.5 },
}

// ─── PALETA DE TERRENOS ────────────────────────────────
const paletaTerrenos = [
    { color: '#b45309', fill: '#fbbf24' },
    { color: '#065f46', fill: '#34d399' },
    { color: '#1e40af', fill: '#60a5fa' },
    { color: '#7c3aed', fill: '#a78bfa' },
    { color: '#9f1239', fill: '#fb7185' },
    { color: '#0e7490', fill: '#22d3ee' },
    { color: '#92400e', fill: '#fcd34d' },
    { color: '#3730a3', fill: '#818cf8' },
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

// ─── HELPER: PUNTO DENTRO DE POLÍGONO ─────────────────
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

// ─── HELPER: PUNTO MÁS CERCANO EN SEGMENTO ────────────
const puntoMasCercanoEnSegmento = (
    p: L.LatLng, a: L.LatLng, b: L.LatLng
): L.LatLng => {
    const dx = b.lat - a.lat
    const dy = b.lng - a.lng
    const lenSq = dx * dx + dy * dy
    if (lenSq === 0) return a
    let t = ((p.lat - a.lat) * dx + (p.lng - a.lng) * dy) / lenSq
    t = Math.max(0, Math.min(1, t))
    return L.latLng(a.lat + t * dx, a.lng + t * dy)
}

// ─── HELPER: PUNTO MÁS CERCANO EN BORDE ───────────────
const puntoMasCercanoEnBorde = (
    punto: L.LatLng, poligono: L.LatLng[]
): L.LatLng => {
    let menorDistancia = Infinity
    let puntoMasCercano = poligono[0]
    for (let i = 0; i < poligono.length; i++) {
        const a = poligono[i]
        const b = poligono[(i + 1) % poligono.length]
        const candidato = puntoMasCercanoEnSegmento(punto, a, b)
        const distancia = punto.distanceTo(candidato)
        if (distancia < menorDistancia) {
            menorDistancia = distancia
            puntoMasCercano = candidato
        }
    }
    return puntoMasCercano
}

// ─── HELPER: SNAP AL BORDE ────────────────────────────
const snapAlBorde = (punto: L.LatLng, capa: L.FeatureGroup): L.LatLng => {
    let puntoAjustado = punto
    capa.eachLayer((terreno: any) => {
        const latlngs: L.LatLng[] = terreno.getLatLngs()[0]
        if (isPointInPolygon(puntoAjustado, latlngs)) {
            puntoAjustado = puntoMasCercanoEnBorde(puntoAjustado, latlngs)
        }
    })
    return puntoAjustado
}

// ─── ESTILO SEGÚN TIPO DE FEATURE ─────────────────────
const getEstilo = (feature: any) => {
    const p = feature.properties
    if (p?.boundary === 'administrative') return estilos.limite
    if (p?.building === 'yes')            return estilos.edificio
    if (p?.landuse)                       return estilos.zona
    if (p?.highway)                       return estilos.calle
    if (p?.waterway)                      return estilos.rio
    return estilos.default
}

// ─── POPUP GEOJSON ─────────────────────────────────────
const getPopup = (feature: any): string | null => {
    const p = feature.properties
    if (!p) return null
    if (p.boundary === 'administrative') {
        return `<div style="font-size:13px">
            <p style="font-weight:bold;font-size:14px;margin-bottom:4px">${p.name ?? 'Municipio'}</p>
            <p><b>ID INEGI:</b> ${p['INEGI:MUNID'] ?? 'N/A'}</p>
        </div>`
    }
    if (p.highway) {
        return `<div style="font-size:13px">
            <p style="font-weight:bold">${p.name ?? 'Calle sin nombre'}</p>
            <p><b>Tipo:</b> ${p.highway}</p>
        </div>`
    }
    if (p.building) {
        return `<div style="font-size:13px">
            <p style="font-weight:bold">${p.name ?? 'Edificio'}</p>
            ${p.shop ? `<p><b>Tipo:</b> ${p.shop}</p>` : ''}
        </div>`
    }
    if (p.waterway) {
        return `<div style="font-size:13px">
            <p style="font-weight:bold">${p.name ?? 'Cuerpo de agua'}</p>
            <p><b>Tipo:</b> ${p.waterway}</p>
        </div>`
    }
    return null
}

// ─── POPUP TERRENO ─────────────────────────────────────
const generarPopupTerreno = (props: any): string => {
    const estadoColor: Record<string, string> = {
        pagado:       '#16a34a',
        pendiente:    '#d97706',
        parcial:      '#2563eb',
        vencido:      '#dc2626',
        sin_registro: '#6b7280',
    }
    const estadoTexto: Record<string, string> = {
        pagado:       '✅ Pagado',
        pendiente:    '⏳ Pendiente',
        parcial:      '🔵 Parcial',
        vencido:      '❌ Vencido',
        sin_registro: '➖ Sin registro',
    }
    const estado = props.predial_estado ?? 'sin_registro'

    return `
        <div style="min-width:220px;font-size:13px">
            <p style="font-weight:bold;font-size:15px;margin-bottom:6px">
                ${props.nombre_lote ?? props.clave_catastral ?? 'Terreno'}
            </p>
            <p><b>Clave:</b> ${props.clave_catastral ?? 'N/A'}</p>
            <hr style="margin:6px 0">
            <p style="font-weight:bold;margin-bottom:4px">👤 Propietario</p>
            <p>${props.ciudadano_nombre ?? ''} ${props.ciudadano_apellidos ?? ''}</p>
            <p><b>Tel:</b> ${props.ciudadano_telefono ?? 'N/A'}</p>
            <hr style="margin:6px 0">
            <p><b>Área:</b> ${Number(props.area_m2 ?? 0).toFixed(2)} m²</p>
            <p><b>Uso de suelo:</b> ${props.uso_suelo ?? 'N/A'}</p>
            <hr style="margin:6px 0">
            <p>
                <b>Predial ${new Date().getFullYear()}:</b>
                <span style="color:${estadoColor[estado]};font-weight:bold">
                    ${estadoTexto[estado]}
                </span>
            </p>
            ${props.predial_monto
                ? `<p><b>Monto:</b> $${Number(props.predial_monto).toFixed(2)}</p>`
                : ''}
            ${props.notas
                ? `<p style="color:#6b7280;margin-top:4px;font-style:italic">${props.notas}</p>`
                : ''}
        </div>
    `
}

// ─── CARGA SCRIPT DINÁMICO ─────────────────────────────
const cargarScript = (src: string): Promise<void> => {
    return new Promise((resolve, reject) => {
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

// ─── CARGAR TERRENOS GUARDADOS ─────────────────────────
const cargarTerrenosGuardados = async () => {
    if (!terrenosLayerRef) {
        console.error('❌ terrenosLayerRef es null')
        return
    }

    try {
        const response = await fetch('/api/terrenos')

        if (!response.ok) {
            console.error('❌ Error API:', response.status, response.statusText)
            return
        }

        const geojson = await response.json()
        console.log('📦 Terrenos recibidos:', geojson)

        if (!geojson.features?.length) {
            console.log('ℹ️ No hay terrenos guardados')
            return
        }

        geojson.features.forEach((feature: any) => {
            const props = feature.properties

            const layer = L.geoJSON(feature, {
                style: {
                    color:       props.color         ?? '#b45309',
                    weight:      2,
                    opacity:     1,
                    fillColor:   props.color_relleno ?? '#fbbf24',
                    fillOpacity: 0.45,
                },
            })

            layer.eachLayer((l: any) => {
                l.bindPopup(generarPopupTerreno(props))
                terrenosLayerRef!.addLayer(l)
            })
        })

        console.log(`✅ ${geojson.features.length} terrenos cargados en el mapa`)

    } catch (error) {
        console.error('❌ Error cargando terrenos:', error)
    }
}

// ─── GUARDAR TERRENO EN BD ─────────────────────────────
const guardarTerreno = async (
    geojson: any,
    area: number,
    estilo: any,
    layer: any,           // ← Nuevo parámetro
    terrenosLayer: L.FeatureGroup
) => {
    let ciudadanos: any[] = []
    try {
        const res = await fetch('/api/ciudadanos')
        ciudadanos = await res.json()
    } catch (_) {}

    const opcionesCiudadanos = ciudadanos.map((c: any) =>
        `<option value="${c.id}">${c.nombre} ${c.apellidos}</option>`
    ).join('')

    const centro = layer.getBounds().getCenter()

    const popup = L.popup({ closeOnClick: false, autoClose: false })
        .setLatLng(centro)
        .setContent(`
            <div style="min-width:240px;font-size:13px">
                <p style="font-weight:bold;font-size:14px;margin-bottom:10px">
                    📋 Datos del Terreno
                </p>

                <label style="display:block;margin-bottom:2px">Clave Catastral *</label>
                <input id="inp-clave" type="text" placeholder="Ej: A-001"
                    style="width:100%;padding:5px;border:1px solid #ccc;
                           border-radius:4px;margin-bottom:8px;box-sizing:border-box"/>

                <label style="display:block;margin-bottom:2px">Nombre del Lote</label>
                <input id="inp-lote" type="text" placeholder="Ej: Lote Norte"
                    style="width:100%;padding:5px;border:1px solid #ccc;
                           border-radius:4px;margin-bottom:8px;box-sizing:border-box"/>

                <label style="display:block;margin-bottom:2px">Ciudadano *</label>
                <select id="sel-ciudadano"
                    style="width:100%;padding:5px;border:1px solid #ccc;
                           border-radius:4px;margin-bottom:4px;box-sizing:border-box">
                    <option value="">-- Seleccionar ciudadano --</option>
                    ${opcionesCiudadanos}
                </select>

                <details style="margin-bottom:8px">
                    <summary style="cursor:pointer;color:#1d4ed8;font-size:12px">
                        + Registrar nuevo ciudadano
                    </summary>
                    <div style="margin-top:8px;padding:8px;background:#f9fafb;
                                border-radius:4px;border:1px solid #e5e7eb">
                        <input id="inp-nombre" type="text" placeholder="Nombre *"
                            style="width:100%;padding:4px;border:1px solid #ccc;
                                   border-radius:4px;margin-bottom:4px;box-sizing:border-box"/>
                        <input id="inp-apellidos" type="text" placeholder="Apellidos *"
                            style="width:100%;padding:4px;border:1px solid #ccc;
                                   border-radius:4px;margin-bottom:4px;box-sizing:border-box"/>
                        <input id="inp-telefono" type="text" placeholder="Teléfono"
                            style="width:100%;padding:4px;border:1px solid #ccc;
                                   border-radius:4px;margin-bottom:4px;box-sizing:border-box"/>
                        <input id="inp-curp" type="text" placeholder="CURP"
                            style="width:100%;padding:4px;border:1px solid #ccc;
                                   border-radius:4px;box-sizing:border-box"/>
                    </div>
                </details>

                <label style="display:block;margin-bottom:2px">Uso de Suelo</label>
                <select id="sel-uso"
                    style="width:100%;padding:5px;border:1px solid #ccc;
                           border-radius:4px;margin-bottom:8px;box-sizing:border-box">
                    <option value="habitacional">Habitacional</option>
                    <option value="comercial">Comercial</option>
                    <option value="industrial">Industrial</option>
                    <option value="agricola">Agrícola</option>
                    <option value="otro">Otro</option>
                </select>

                <label style="display:block;margin-bottom:2px">Área (m²)</label>
                <input id="inp-area" type="number" value="${area.toFixed(2)}" readonly
                    style="width:100%;padding:5px;border:1px solid #ccc;border-radius:4px;
                           background:#f3f4f6;margin-bottom:8px;box-sizing:border-box"/>

                <label style="display:block;margin-bottom:2px">Notas</label>
                <textarea id="inp-notas" rows="2" placeholder="Observaciones..."
                    style="width:100%;padding:5px;border:1px solid #ccc;border-radius:4px;
                           margin-bottom:8px;box-sizing:border-box;resize:none"></textarea>

                <p id="inp-error"
                    style="color:#dc2626;font-size:12px;display:none;margin-bottom:6px">
                    ⚠️ Completa los campos obligatorios
                </p>

                <div style="display:flex;gap:8px">
                    <button id="btn-cancelar"
                        style="flex:1;padding:6px;background:#f3f4f6;border:1px solid #ccc;
                               border-radius:4px;cursor:pointer">
                        Cancelar
                    </button>
                    <button id="btn-guardar"
                        style="flex:2;padding:6px;background:#1d4ed8;color:white;
                               border:none;border-radius:4px;cursor:pointer;font-weight:bold">
                        💾 Guardar
                    </button>
                </div>
            </div>
        `)
        .openOn(mapa!)

    setTimeout(() => {
        // Cancelar → remueve el polígono del mapa
        document.getElementById('btn-cancelar')?.addEventListener('click', () => {
            terrenosLayer.removeLayer(layer) // ← Elimina el polígono si cancela
            mapa!.closePopup()
        })

        document.getElementById('btn-guardar')?.addEventListener('click', async () => {
            const clave       = (document.getElementById('inp-clave') as HTMLInputElement)?.value?.trim()
            const lote        = (document.getElementById('inp-lote') as HTMLInputElement)?.value?.trim()
            const ciudadanoId = (document.getElementById('sel-ciudadano') as HTMLSelectElement)?.value
            const nombre      = (document.getElementById('inp-nombre') as HTMLInputElement)?.value?.trim()
            const apellidos   = (document.getElementById('inp-apellidos') as HTMLInputElement)?.value?.trim()
            const telefono    = (document.getElementById('inp-telefono') as HTMLInputElement)?.value?.trim()
            const curp        = (document.getElementById('inp-curp') as HTMLInputElement)?.value?.trim()
            const uso         = (document.getElementById('sel-uso') as HTMLSelectElement)?.value
            const areaVal     = (document.getElementById('inp-area') as HTMLInputElement)?.value
            const notas       = (document.getElementById('inp-notas') as HTMLTextAreaElement)?.value?.trim()
            const errorEl     = document.getElementById('inp-error')

            const tieneNuevo = nombre && apellidos
            const tieneExist = ciudadanoId !== ''

            if (!clave || (!tieneExist && !tieneNuevo)) {
                if (errorEl) errorEl.style.display = 'block'
                return
            }

            const btn = document.getElementById('btn-guardar') as HTMLButtonElement
            btn.textContent = '⏳ Guardando...'
            btn.disabled = true

            try {
                let idCiudadano = ciudadanoId

                if (!tieneExist && tieneNuevo) {
                    const resCiud = await fetch('/api/ciudadanos', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ nombre, apellidos, telefono, curp }),
                    })
                    if (!resCiud.ok) {
                        const err = await resCiud.json()
                        throw new Error(err.message ?? 'Error al crear ciudadano')
                    }
                    const ciudadano = await resCiud.json()
                    idCiudadano = ciudadano.id
                }

                const resTerreno = await fetch('/api/terrenos', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        ciudadano_id:    idCiudadano,
                        clave_catastral: clave,
                        nombre_lote:     lote || null,
                        area_m2:         parseFloat(areaVal),
                        uso_suelo:       uso,
                        notas:           notas || null,
                        color:           estilo.color,
                        color_relleno:   estilo.fillColor,
                        geometry:        JSON.stringify(geojson.geometry),
                    }),
                })

                if (!resTerreno.ok) {
                    const err = await resTerreno.json()
                    throw new Error(err.message ?? 'Error al guardar terreno')
                }

                // Actualiza el popup del polígono ya dibujado
                const ciudadanoSeleccionado = ciudadanos.find((c: any) => c.id == idCiudadano)
                layer.bindPopup(generarPopupTerreno({
                    clave_catastral:     clave,
                    nombre_lote:         lote,
                    ciudadano_nombre:    tieneNuevo ? nombre : ciudadanoSeleccionado?.nombre,
                    ciudadano_apellidos: tieneNuevo ? apellidos : ciudadanoSeleccionado?.apellidos,
                    ciudadano_telefono:  tieneNuevo ? telefono : ciudadanoSeleccionado?.telefono,
                    area_m2:             parseFloat(areaVal),
                    uso_suelo:           uso,
                    notas:               notas,
                    predial_estado:      'pendiente',
                }))

                mapa!.closePopup()
                console.log('✅ Terreno guardado')

            } catch (err: any) {
                console.error('Error:', err)
                btn.textContent = `❌ ${err.message ?? 'Error'}`
                btn.disabled = false
            }
        })
    }, 100)
}

// ─── MODO ADMIN ────────────────────────────────────────
const iniciarModoAdmin = () => {
    if (!mapa) return
    if (!(L as any).Control?.Draw) {
        console.error('Leaflet Draw no está cargado')
        return
    }

    ;(L as any).drawLocal = {
        draw: {
            toolbar: {
                actions: { title: 'Cancelar dibujo', text: 'Cancelar' },
                finish: { title: 'Finalizar dibujo', text: 'Finalizar' },
                undo: { title: 'Eliminar último punto', text: 'Eliminar último punto' },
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
                circle: { tooltip: { start: 'Click y arrastra para dibujar un círculo.' }, radius: 'Radio' },
                circlemarker: { tooltip: { start: 'Click en el mapa para colocar un marcador circular.' } },
                marker: { tooltip: { start: 'Click en el mapa para colocar un marcador.' } },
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
                        end: 'Click en el último punto para finalizar.',
                    },
                },
                rectangle: { tooltip: { start: 'Click y arrastra para dibujar un rectángulo.' } },
                simpleshape: { tooltip: { end: 'Suelta el mouse para finalizar el dibujo.' } },
            },
        },
        edit: {
            toolbar: {
                actions: {
                    save: { title: 'Guardar cambios', text: 'Guardar' },
                    cancel: { title: 'Cancelar edición', text: 'Cancelar' },
                    clearAll: { title: 'Eliminar todos', text: 'Eliminar todo' },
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
                        text: 'Arrastra los puntos para editar.',
                        subtext: 'Click en Cancelar para deshacer los cambios.',
                    },
                },
                remove: { tooltip: { text: 'Click en un terreno para eliminarlo.' } },
            },
        },
    }

    const terrenosLayer = terrenosLayerRef!

    let dibujando = false

    mapa.on((L as any).Draw.Event.DRAWSTART, () => { dibujando = true })
    mapa.on((L as any).Draw.Event.DRAWSTOP,  () => {
        dibujando = false
        mapa!.getContainer().style.cursor = ''
    })

    // Snap en tiempo real
    mapa.on('click', (e: L.LeafletMouseEvent) => {
        if (!dibujando) return
        const snap = snapAlBorde(e.latlng, terrenosLayer)
        if (snap.lat !== e.latlng.lat || snap.lng !== e.latlng.lng) {
            const indicador = L.circleMarker(snap, {
                radius: 6, color: '#dc2626',
                fillColor: '#fca5a5', fillOpacity: 0.8, weight: 2,
            }).addTo(mapa!)
            setTimeout(() => indicador.remove(), 800)
        }
    })

    // Cursor según posición
    mapa.on('mousemove', (e: L.LeafletMouseEvent) => {
        if (!dibujando) return
        let dentro = false
        terrenosLayer.eachLayer((t: any) => {
            if (isPointInPolygon(e.latlng, t.getLatLngs()[0])) dentro = true
        })
        mapa!.getContainer().style.cursor = dentro ? 'not-allowed' : 'crosshair'
    })

    const drawControl = new (L as any).Control.Draw({
        position: 'topright',
        draw: {
            polygon: {
                allowIntersection: false,
                showArea: true,
                showLength: true,
                metric: true,
                feet: false,
                shapeOptions: {
                    color: '#b45309', weight: 2, opacity: 1,
                    fillColor: '#fbbf24', fillOpacity: 0.45,
                },
            },
            polyline: false, rectangle: false,
            circle: false, circlemarker: false, marker: false,
        },
        edit: {
            featureGroup: terrenosLayer,
            remove: true,
        },
    })

    mapa.addControl(drawControl)

    // ─── EVENTO CREATED ────────────────────────────────
    mapa.on((L as any).Draw.Event.CREATED, (e: any) => {
    // ← Sin async aquí
    const layer = e.layer
    const nuevosLatlngs: L.LatLng[] = layer.getLatLngs()[0]

    // Validación 1: Dentro del municipio
    if (limiteMunicipio) {
        const fueraDeLimite = nuevosLatlngs.some(
            p => !isPointInPolygon(p, limiteMunicipio!)
        )
        if (fueraDeLimite) {
            L.popup()
                .setLatLng(layer.getBounds().getCenter())
                .setContent(`
                    <div style="color:#dc2626;font-weight:bold;text-align:center;padding:4px">
                        ⚠️ El terreno está fuera de<br>los límites del municipio
                    </div>
                `)
                .openOn(mapa!)
            setTimeout(() => mapa!.closePopup(), 3000)
            return
        }
    }

    // Validación 2: Sin superposición
    let intersecta = false
    terrenosLayer.eachLayer((existente: any) => {
        if (intersecta) return
        const latlngsExist: L.LatLng[] = existente.getLatLngs()[0]
        nuevosLatlngs.forEach(p => {
            if (isPointInPolygon(p, latlngsExist)) intersecta = true
        })
        latlngsExist.forEach(p => {
            if (isPointInPolygon(p, nuevosLatlngs)) intersecta = true
        })
    })

    if (intersecta) {
        L.popup()
            .setLatLng(layer.getBounds().getCenter())
            .setContent(`
                <div style="color:#dc2626;font-weight:bold;text-align:center;padding:4px">
                    ⚠️ El terreno se superpone<br>con uno ya existente
                </div>
            `)
            .openOn(mapa!)
        setTimeout(() => mapa!.closePopup(), 3000)
        return
    }

    // Asigna color único
    const estiloUnico = getEstiloTerreno()
    layer.setStyle(estiloUnico)

    // ← Agrega el layer al mapa INMEDIATAMENTE (sin await)
    terrenosLayer.addLayer(layer)

    const area = (L as any).GeometryUtil?.geodesicArea(nuevosLatlngs) ?? 0
    const geojson = layer.toGeoJSON()

    // ← Llama guardarTerreno sin await (manejado internamente)
    guardarTerreno(geojson, area, estiloUnico, layer, terrenosLayer)
})

    // ─── EVENTOS EDITED Y DELETED ───────────────────────
    mapa.on((L as any).Draw.Event.EDITED, (e: any) => {
        console.log('Editado:', e.layers.toGeoJSON())
    })

    mapa.on((L as any).Draw.Event.DELETED, (e: any) => {
        console.log('Eliminado:', e.layers.toGeoJSON())
    })
}

// ─── LIFECYCLE ─────────────────────────────────────────
onMounted(async () => {
    ;(window as any).L = L

    await cargarScript(
        'https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js'
    )

    mapa = L.map('mapa-catastro').setView([17.2235, -96.8237], 14)

    // Capas base
    const capaOSM = L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        { attribution: '© OpenStreetMap contributors', maxZoom: 19 }
    )
    const capaSatelital = L.tileLayer(
        'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
        { attribution: '© Google Maps', maxZoom: 21 }
    )
    const capaHibrida = L.tileLayer(
        'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
        { attribution: '© Google Maps', maxZoom: 21 }
    )

    capaOSM.addTo(mapa)
    L.control.layers(
        { '🗺️ Mapa': capaOSM, '🛰️ Satélite': capaSatelital, '🛰️ Híbrido': capaHibrida },
        {},
        { position: 'topleft', collapsed: false }
    ).addTo(mapa)

    // Capa de terrenos (compartida)
    terrenosLayerRef = new L.FeatureGroup()
    mapa.addLayer(terrenosLayerRef)

    try {
        const response = await fetch('/geojson/Mapa_Completo.geojson')
        const data = await response.json()

        const capaGeojson = L.geoJSON(data, {
            style: getEstilo,
            onEachFeature: (feature, layer) => {
                const popup = getPopup(feature)
                if (popup) layer.bindPopup(popup)

                // Extrae límite del municipio
                if (feature.properties?.boundary === 'administrative') {
                    const geom = feature.geometry
                    if (geom.type === 'Polygon') {
                        limiteMunicipio = geom.coordinates[0].map(
                            ([lng, lat]: number[]) => L.latLng(lat, lng)
                        )
                    } else if (geom.type === 'MultiPolygon') {
                        const masGrande = geom.coordinates.reduce(
                            (mayor: any, actual: any) =>
                                actual[0].length > mayor[0].length ? actual : mayor
                        )
                        limiteMunicipio = masGrande[0].map(
                            ([lng, lat]: number[]) => L.latLng(lat, lng)
                        )
                    }
                    console.log('✅ Límite cargado:', limiteMunicipio?.length, 'puntos')
                }
            },
        }).addTo(mapa!)

        mapa!.fitBounds(capaGeojson.getBounds(), { padding: [30, 30] })

        // Carga terrenos guardados (admin y ciudadanos los ven)
        await cargarTerrenosGuardados()

        // Activa herramientas de dibujo solo para admin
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
            🖊️ <b>Modo Admin:</b> Usa el panel derecho para dibujar terrenos.
            Click para colocar puntos, click en el primer punto para cerrar.
        </div>

        <div
            id="mapa-catastro"
            class="w-full rounded-xl"
            style="height: 550px; z-index: 0;"
        />
    </div>
</template>