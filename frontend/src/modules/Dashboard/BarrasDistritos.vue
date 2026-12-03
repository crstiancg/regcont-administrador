<template>
  <AppChart
    :option="option"
    :height="height"
    @seleccionar="onClick"
  />
</template>

<script setup>
import { computed } from 'vue'
import AppChart from '@/components/charts/AppChart.vue'
import { num, pct } from '@/utils/formato'
import { conAlfa } from './colores'

const props = defineProps({
  distritos: { type: Array, required: true },
  candidatos: { type: Array, required: true },
  seleccionado: { type: Number, default: null },
  height: { type: String, default: '420px' }
})
const emit = defineEmits(['seleccionar'])

// De mayor a menor electorado: arriba los que más pesan.
const orden = computed(() => [...props.distritos].sort((a, b) => a.electores_onpe - b.electores_onpe))

const option = computed(() => ({
  grid: { left: 8, right: 56, top: 28, bottom: 8, outerBoundsMode: 'same', outerBoundsContain: 'axisLabel' },
  legend: { top: 0, left: 0, itemWidth: 10, itemHeight: 10, icon: 'roundRect' },
  tooltip: {
    trigger: 'axis',
    axisPointer: { type: 'shadow' },
    formatter: (items) => {
      const d = orden.value[items[0].dataIndex]
      return `<b>${d.nombre}</b><br/>` + props.candidatos.map((c) =>
        `${c.codigo}: <b>${pct(d.pct_votos[c.codigo])}</b> (${num(d.votos[c.codigo])})`).join('<br/>') +
        `<br/><span style="opacity:.7">Avance ${pct(d.pct_avance)}</span>`
    }
  },
  xAxis: { type: 'value', max: 100, axisLabel: { formatter: '{value}%' } },
  yAxis: {
    type: 'category',
    data: orden.value.map((d) => d.nombre),
    axisLabel: { fontSize: 11, fontWeight: 600 }
  },
  series: props.candidatos.map((c, i) => ({
    name: `${c.codigo} · ${c.sigla || c.organizacion || c.nombre}`,
    type: 'bar',
    stack: 'votos',
    barWidth: 14,
    // Color a nivel de serie para que la leyenda lo use; el de cada barra atenúa al filtrar.
    itemStyle: { color: c.color },
    data: orden.value.map((d) => ({
      value: d.pct_votos[c.codigo],
      itemStyle: {
        color: !props.seleccionado || props.seleccionado === d.id ? c.color : conAlfa(c.color, 0.25),
        borderRadius: i === 0 ? [4, 0, 0, 4] : [0, 4, 4, 0]
      }
    })),
    label: {
      show: i === props.candidatos.length - 1,
      position: 'right',
      fontSize: 10.5,
      formatter: ({ dataIndex }) => `${pct(orden.value[dataIndex].pct_avance)} avance`
    }
  }))
}))

function onClick (e) {
  const d = orden.value[e.dataIndex]
  if (d) emit('seleccionar', props.seleccionado === d.id ? null : d.id)
}
</script>
