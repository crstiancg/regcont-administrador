<template>
  <div class="buscador">
    <q-input
      v-model="numero"
      dense
      outlined
      inputmode="numeric"
      maxlength="6"
      placeholder="N° de mesa"
      class="buscador__input"
      @keyup.enter="buscar"
    >
      <template #prepend>
        <q-icon name="manage_search" />
      </template>
      <template #append>
        <q-btn
          flat
          dense
          round
          icon="arrow_forward"
          :loading="cargando"
          aria-label="Buscar mesa"
          @click="buscar"
        />
      </template>
    </q-input>

    <AppDialog
      v-model="abierto"
      :title="mesa ? `Mesa ${mesa.numero}` : 'Mesa'"
      size="md"
    >
      <div
        v-if="mesa"
        class="buscador__detalle"
      >
        <div class="buscador__fila"><span>Distrito</span><b>{{ mesa.local.distrito }}</b></div>
        <div class="buscador__fila"><span>Local</span><b>{{ mesa.local.nombre }}</b></div>
        <div class="buscador__fila"><span>Electores hábiles</span><b>{{ mesa.electores_habiles ?? '—' }}</b></div>
        <div class="buscador__fila"><span>Coordinador</span><b>{{ persona(mesa.coordinador) }}</b></div>
        <div class="buscador__fila"><span>Personero</span><b>{{ persona(mesa.personero) }}</b></div>
        <div class="buscador__fila">
          <span>Situación</span>
          <AppChip
            :status="mesa.acta ? estadoChip(mesa.situacion) : 'warning'"
            :label="mesa.situacion"
          />
        </div>
        <template v-if="mesa.acta">
          <q-separator class="q-my-sm" />
          <div
            v-for="c in candidatos"
            :key="c.codigo"
            class="buscador__fila"
          >
            <span><span
              class="buscador__punto"
              :style="{ background: c.color }"
            />{{ c.codigo }} · {{ c.nombre }}</span><b class="text-mono">{{ mesa.acta.votos[c.codigo] }}</b>
          </div>
          <div class="buscador__fila"><span>Blancos / Nulos / Impugnados</span><b class="text-mono">{{ mesa.acta.votos_blancos }} / {{ mesa.acta.votos_nulos }} / {{ mesa.acta.votos_impugnados }}</b></div>
          <div class="buscador__fila"><span>Total emitidos</span><b class="text-mono">{{ mesa.acta.total_emitidos }}</b></div>
          <div class="buscador__fila"><span>Registrado</span><b>{{ fechaHora(mesa.acta.sincronizado_en) }} · {{ mesa.acta.origen }}<template v-if="mesa.acta.registrado_por"> · {{ mesa.acta.registrado_por }}</template></b></div>
          <div
            v-if="mesa.acta.observaciones"
            class="buscador__obs"
          >
            {{ mesa.acta.observaciones }}
          </div>
          <template v-if="mesa.acta.historial?.length > 1">
            <q-separator class="q-my-sm" />
            <div class="buscador__hist">Historial ({{ mesa.acta.historial.length }} cambios)</div>
            <div
              v-for="(h, i) in mesa.acta.historial"
              :key="i"
              class="buscador__fila buscador__fila--hist"
            >
              <span>{{ fechaHora(h.fecha) }} · {{ h.usuario ?? '—' }} ({{ h.origen }})</span>
              <b class="text-mono">{{ Object.entries(h.datos_nuevos.votos).map(([k, v]) => `${k} ${v}`).join(' · ') }}</b>
            </div>
          </template>
        </template>
      </div>
    </AppDialog>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { Notify } from 'quasar'
import AppChip from '@/components/AppChip.vue'
import AppDialog from '@/components/AppDialog.vue'
import MesaService from '@/services/MesaService'
import { estadoChip, fechaHora } from '@/utils/formato'

defineProps({ candidatos: { type: Array, required: true } })

const numero = ref('')
const cargando = ref(false)
const abierto = ref(false)
const mesa = ref(null)

const persona = (p) => p ? `${p.nombres} ${p.apellidos} · DNI ${p.dni}${p.celular ? ` · ${p.celular}` : ''}` : '—'

async function buscar () {
  const n = numero.value.replace(/\D/g, '')
  if (!n) return
  cargando.value = true
  try {
    mesa.value = await MesaService.get(n.padStart(6, '0'))
    abierto.value = true
  } catch (error) {
    Notify.create({ type: 'warning', message: error.response?.status === 404 ? `La mesa ${n.padStart(6, '0')} no existe.` : 'No se pudo buscar la mesa.' })
  } finally {
    cargando.value = false
  }
}
</script>

<style lang="scss" scoped>
.buscador__input {
  width: 190px;
}

.buscador__detalle {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.buscador__fila {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  font-size: 13px;

  span {
    color: var(--app-ink-2);
  }

  b {
    color: var(--app-ink);
    text-align: right;
  }

  &--hist {
    font-size: 12px;
  }
}

.buscador__punto {
  display: inline-block;
  width: 8px;
  height: 8px;
  margin-right: 6px;
  border-radius: 2px;
}

.buscador__obs {
  padding: 8px 10px;
  border-radius: 8px;
  background: var(--app-tint-warning);
  color: var(--app-ink-warning);
  font-size: 12.5px;
}

.buscador__hist {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  color: var(--app-ink-2);
}

.text-mono {
  font-family: $font-mono;
}
</style>
