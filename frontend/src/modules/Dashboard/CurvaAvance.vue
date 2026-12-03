<template>
  <AppChart
    :option="option"
    :height="height"
  />
</template>

<script setup>
import { computed } from 'vue'
import AppChart from '@/components/charts/AppChart.vue'
import { num } from '@/utils/formato'

const props = defineProps({
  serie: { type: Array, required: true },
  meta: { type: Number, default: 0 },
  height: { type: String, default: '260px' }
})

const option = computed(() => ({
  grid: { left: 8, right: 16, top: 24, bottom: 8, outerBoundsMode: 'same', outerBoundsContain: 'axisLabel' },
  tooltip: {
    trigger: 'axis',
    formatter: (items) => `${items[0].axisValue}<br/>Acumulado: <b>${num(items[0].value)}</b><br/>En la hora: ${num(props.serie[items[0].dataIndex].actas)}`
  },
  xAxis: { type: 'category', boundaryGap: false, data: props.serie.map((p) => p.hora.slice(11, 16)) },
  yAxis: { type: 'value', max: (v) => Math.max(v.max, props.meta) },
  series: [{
    type: 'line',
    smooth: true,
    symbol: 'circle',
    symbolSize: 6,
    lineStyle: { width: 3, color: '#64748B' },
    itemStyle: { color: '#64748B' },
    areaStyle: {
      color: {
        type: 'linear', x: 0, y: 0, x2: 0, y2: 1,
        colorStops: [{ offset: 0, color: 'rgba(100,116,139,0.35)' }, { offset: 1, color: 'rgba(100,116,139,0)' }]
      }
    },
    data: props.serie.map((p) => p.acumulado),
    markLine: props.meta
      ? { symbol: 'none', label: { formatter: `Meta ${num(props.meta)}`, position: 'insideEndTop', fontSize: 10 }, lineStyle: { type: 'dashed', color: '#94A3B8' }, data: [{ yAxis: props.meta }] }
      : undefined
  }]
}))
</script>
