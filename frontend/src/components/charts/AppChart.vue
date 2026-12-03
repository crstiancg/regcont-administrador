<template>
  <VChart
    class="app-chart"
    :option="option"
    :theme="$q.dark.isActive ? 'regcont-oscuro' : 'regcont-claro'"
    :style="{ height }"
    :loading="loading"
    :loading-options="{ text: '', color: '#94A3B8', maskColor: 'transparent' }"
    autoresize
    @click="(e) => emit('seleccionar', e)"
  />
</template>

<script setup>
import VChart from 'vue-echarts'
import '@/utils/echarts'

defineProps({
  option: { type: Object, required: true },
  height: { type: String, default: '320px' },
  loading: { type: Boolean, default: false }
})

const emit = defineEmits(['seleccionar'])
</script>

<style scoped>
.app-chart {
  width: 100%;
}
</style>
