<template>
  <AppCard :class="['kpi-cand', { 'kpi-cand--lider': lider }]">
    <div
      class="kpi-cand__barra"
      :style="{ background: candidato.color }"
    />
    <div class="kpi-cand__head">
      <span
        v-if="candidato.foto"
        class="kpi-cand__foto"
        :style="{ borderColor: candidato.color }"
      >
        <img
          :src="foto"
          :alt="candidato.nombre"
          loading="lazy"
        >
        <span
          class="kpi-cand__fotoCodigo"
          :style="{ background: candidato.color }"
        >{{ candidato.codigo }}</span>
      </span>
      <span
        v-else
        class="kpi-cand__codigo"
        :style="{ background: candidato.color }"
      >{{ candidato.codigo }}</span>
      <div class="kpi-cand__quien">
        <div class="kpi-cand__nombre">{{ candidato.nombre }}</div>
        <div class="kpi-cand__org">{{ candidato.organizacion }}</div>
      </div>
      <q-icon
        v-if="lider"
        name="emoji_events"
        size="20px"
        class="kpi-cand__trofeo"
      >
        <q-tooltip>Va primero</q-tooltip>
      </q-icon>
    </div>
    <div class="kpi-cand__pct">{{ pct(porcentaje) }}</div>
    <div class="kpi-cand__votos">{{ num(votos) }} votos válidos</div>
    <div class="kpi-cand__track">
      <div
        class="kpi-cand__fill"
        :style="{ width: `${porcentaje}%`, background: candidato.color }"
      />
    </div>
    <div
      v-if="primeraVuelta !== null"
      class="kpi-cand__ref"
    >
      1.ª vuelta: {{ pct(primeraVuelta) }}
      <span :class="diferencia >= 0 ? 'kpi-cand__sube' : 'kpi-cand__baja'">
        ({{ diferencia >= 0 ? '+' : '' }}{{ diferencia.toFixed(1) }} pts)
      </span>
    </div>
  </AppCard>
</template>

<script setup>
import { computed } from 'vue'
import AppCard from '@/components/AppCard.vue'
import { num, pct } from '@/utils/formato'

const props = defineProps({
  candidato: { type: Object, required: true },
  votos: { type: Number, default: 0 },
  porcentaje: { type: Number, default: 0 },
  primeraVuelta: { type: Number, default: null },
  lider: { type: Boolean, default: false }
})

// La ruta viene relativa a public/; BASE_URL la resuelve aunque se publique en un subdirectorio.
const foto = computed(() => props.candidato.foto ? import.meta.env.BASE_URL + props.candidato.foto : null)
const diferencia = computed(() => props.porcentaje - (props.primeraVuelta ?? 0))
</script>

<style lang="scss" scoped>
.kpi-cand {
  position: relative;
  padding: 18px 20px 16px;
  overflow: hidden;
}

.kpi-cand__barra {
  position: absolute;
  inset: 0 auto 0 0;
  width: 4px;
}

.kpi-cand__head {
  display: flex;
  align-items: center;
  gap: 10px;
}

.kpi-cand__codigo {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  color: #fff;
  font-size: 12px;
  font-weight: 800;
  flex-shrink: 0;
}

.kpi-cand__foto {
  position: relative;
  width: 44px;
  height: 44px;
  flex-shrink: 0;
  border: 2px solid;
  border-radius: 50%;

  img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    display: block;
  }
}

.kpi-cand__fotoCodigo {
  position: absolute;
  right: -6px;
  bottom: -4px;
  padding: 1px 4px;
  border: 2px solid var(--app-surface);
  border-radius: 6px;
  color: #fff;
  font-size: 9.5px;
  font-weight: 800;
  line-height: 1.2;
}

.kpi-cand__quien {
  min-width: 0;
  flex: 1;
}

.kpi-cand__nombre {
  font-size: 13px;
  font-weight: 700;
  color: var(--app-ink);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.kpi-cand__org {
  font-size: 11.5px;
  color: var(--app-ink-2);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.kpi-cand__trofeo {
  color: #f3c01e;
}

.kpi-cand__pct {
  margin-top: 14px;
  font-size: 34px;
  font-weight: 800;
  letter-spacing: -1px;
  line-height: 1;
  color: var(--app-ink);
}

.kpi-cand__votos {
  margin-top: 6px;
  font-size: 12.5px;
  color: var(--app-ink-2);
}

.kpi-cand__track {
  height: 6px;
  margin-top: 12px;
  border-radius: 999px;
  background: var(--app-border-subtle);
  overflow: hidden;
}

.kpi-cand__fill {
  height: 100%;
  border-radius: 999px;
  transition: width 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}

.kpi-cand__ref {
  margin-top: 10px;
  font-size: 11.5px;
  color: var(--app-ink-2);
}

.kpi-cand__sube {
  color: var(--app-ink-positive);
  font-weight: 600;
}

.kpi-cand__baja {
  color: var(--app-ink-negative);
  font-weight: 600;
}
</style>
