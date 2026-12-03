<template>
  <CampoApp />
</template>

<script setup>
import CampoApp from '@/modules/Campo/CampoApp.vue'

// Fuera del layout de oficina: pantalla móvil propia del personero/coordinador.
definePage({ meta: { permiso: 'actas.registrar' } })
</script>
