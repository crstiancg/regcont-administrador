<template>
  <AppChart
    :option="option"
    :height="height"
  />
</template>

<script setup>
import { computed } from 'vue'
import { useQuasar } from 'quasar'
import AppChart from '@/components/charts/AppChart.vue'
import { num, pct } from '@/utils/formato'

const props = defineProps({
  estados: { type: Array, required: true },
  avance: { type: Number, default: 0 },
  height: { type: String, default: '260px' }
})

const $q = useQuasar()

const option = computed(() => ({
  tooltip: { trigger: 'item', formatter: ({ name, value, percent }) => `${name}: <b>${num(value)}</b> (${percent}%)` },
  legend: { bottom: 0, itemWidth: 10, itemHeight: 10, icon: 'circle', textStyle: { fontSize: 11 } },
  title: {
    text: pct(props.avance),
    subtext: 'actas computadas',
    left: 'center',
    top: '33%',
    textStyle: { fontSize: 24, fontWeight: 800, color: $q.dark.isActive ? '#F8FAFC' : '#1F2937' },
    subtextStyle: { fontSize: 11 }
  },
  series: [{
    type: 'pie',
    radius: ['58%', '78%'],
    center: ['50%', '42%'],
    avoidLabelOverlap: true,
    label: { show: false },
    itemStyle: { borderColor: $q.dark.isActive ? '#020101' : '#FFFFFF', borderWidth: 2 },
    data: props.estados.filter((e) => e.total > 0).map((e) => ({ name: e.nombre, value: e.total, itemStyle: { color: e.color } }))
  }]
}))
</script>
