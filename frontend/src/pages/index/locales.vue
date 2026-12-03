<template>
  <q-page>
    <LocalesList />
  </q-page>
</template>

<script setup>
import LocalesList from '@/modules/Locales/LocalesList.vue'

definePage({ meta: { permiso: 'coordinadores.gestionar' } })
</script>
