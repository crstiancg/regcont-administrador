<template>
  <q-page>
    <ActasDigitacion />
  </q-page>
</template>

<script setup>
import ActasDigitacion from '@/modules/Actas/ActasDigitacion.vue'

definePage({ meta: { permiso: 'actas.editar' } })
</script>
