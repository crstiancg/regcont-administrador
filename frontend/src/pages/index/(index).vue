<template>
  <q-page>
    <DashboardPanel />
  </q-page>
</template>

<script setup>
import DashboardPanel from '@/modules/Dashboard/DashboardPanel.vue'

definePage({ meta: { permiso: 'dashboard.ver' } })
</script>
