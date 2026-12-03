<template>
  <div class="fullscreen text-center q-pa-md flex flex-center no-encontrado">
    <div>
      <div class="no-encontrado__codigo">404</div>
      <div class="no-encontrado__texto">Esta página no existe.</div>
      <q-btn
        class="q-mt-xl"
        color="primary"
        text-color="dark"
        unelevated
        to="/"
        label="Volver al inicio"
        no-caps
      />
    </div>
  </div>
</template>

<style scoped>
.no-encontrado {
  background: var(--app-page);
  color: var(--app-ink);
}

.no-encontrado__codigo {
  font-size: 22vh;
  font-weight: 800;
  line-height: 1;
}

.no-encontrado__texto {
  font-size: 20px;
  color: var(--app-ink-2);
}
</style>
