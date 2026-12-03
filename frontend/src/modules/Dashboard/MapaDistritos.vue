<template>
  <AppChart
    :option="option"
    :loading="!listo"
    :height="height"
    @seleccionar="onClick"
  />
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import AppChart from '@/components/charts/AppChart.vue'
import { cargarMapaPuno } from '@/utils/echarts'
import { num, pct } from '@/utils/formato'
import { conAlfa, GRIS } from './colores'

const props = defineProps({
  distritos: { type: Array, required: true },
  candidatos: { type: Array, required: true },
  seleccionado: { type: Number, default: null },
  height: { type: String, default: '420px' }
})
const emit = defineEmits(['seleccionar'])

const listo = ref(false)
onMounted(async () => {
  await cargarMapaPuno()
  listo.value = true
})

const color = (codigo) => props.candidatos.find((c) => c.codigo === codigo)?.color ?? GRIS

const option = computed(() => {
  if (!listo.value) return {}
  return {
    tooltip: {
      trigger: 'item',
      formatter: ({ data }) => {
        if (!data) return ''
        const d = data.distrito
        const filas = props.candidatos.map((c) =>
          `<div style="display:flex;justify-content:space-between;gap:16px"><span><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${c.color};margin-right:6px"></span>${c.codigo}</span><b>${pct(d.pct_votos[c.codigo])}</b></div>`).join('')
        return `<div style="min-width:180px"><b>${d.nombre}</b><div style="opacity:.7;font-size:11px;margin:2px 0 6px">Avance ${pct(d.pct_avance)} · ${num(d.actas_computadas)}/${num(d.mesas_onpe)} actas</div>${filas}</div>`
      }
    },
    series: [{
      type: 'map',
      map: 'puno',
      nameProperty: 'ubigeo',
      roam: false,
      selectedMode: false,
      layoutCenter: ['50%', '50%'],
      layoutSize: '100%',
      label: {
        show: true,
        fontSize: 9.5,
        fontWeight: 600,
        color: '#0F172A',
        formatter: ({ data }) => data?.distrito?.nombre ?? ''
      },
      emphasis: { label: { color: '#0F172A' }, itemStyle: { areaColor: undefined, borderWidth: 2 } },
      itemStyle: { borderColor: '#FFFFFF', borderWidth: 1 },
      data: props.distritos.map((d) => {
        const margen = d.validos ? d.ventaja / d.validos : 0
        const base = d.ganador ? color(d.ganador) : GRIS
        const activo = !props.seleccionado || props.seleccionado === d.id
        return {
          name: d.ubigeo,
          value: d.pct_avance,
          distrito: d,
          itemStyle: {
            areaColor: d.ganador ? conAlfa(base, activo ? 0.35 + Math.min(1, margen / 0.3) * 0.6 : 0.15) : conAlfa(GRIS, activo ? 0.35 : 0.12),
            borderColor: props.seleccionado === d.id ? '#0F172A' : '#FFFFFF',
            borderWidth: props.seleccionado === d.id ? 2.5 : 1
          }
        }
      })
    }]
  }
})

function onClick (e) {
  const id = e.data?.distrito?.id
  if (id) emit('seleccionar', props.seleccionado === id ? null : id)
}
</script>
