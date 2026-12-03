<template>
  <q-page>
    <MesasList />
  </q-page>
</template>

<script setup>
import MesasList from '@/modules/Mesas/MesasList.vue'

definePage({ meta: { permiso: 'actas.ver' } })
</script>
