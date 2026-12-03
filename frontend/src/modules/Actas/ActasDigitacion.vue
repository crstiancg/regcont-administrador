<template>
  <div class="digit app-list-page">
    <AppPageHeader
      title="Digitación de actas"
      subtitle="Mesa → Enter → votos (Enter avanza) → Ctrl+Enter guarda. Queda lista para la siguiente mesa."
    >
      <template #actions>
        <span
          v-if="cola.pendientes.length"
          class="digit__cola"
        >
          <q-icon
            name="schedule_send"
            size="16px"
          />
          {{ cola.pendientes.length }} en cola
          <q-btn
            flat
            dense
            size="sm"
            label="Enviar"
            :loading="cola.sincronizando"
            @click="cola.sincronizar()"
          />
        </span>
        <AppButton
          icon="sync"
          label="Actualizar mesas"
          :loading="catalogo.cargando"
          @click="catalogo.cargar({ forzar: true })"
        />
      </template>
    </AppPageHeader>

    <div class="digit__layout">
      <AppCard class="digit__panel">
        <div class="digit__buscar">
          <label class="digit__mesaLabel">N° de mesa</label>
          <input
            ref="mesaInput"
            v-model="numero"
            class="digit__mesaInput"
            inputmode="numeric"
            maxlength="6"
            placeholder="000000"
            @keydown.enter.prevent="abrir"
          >
          <div
            v-if="mesa"
            class="digit__mesaInfo"
          >
            <div class="digit__mesaLocal">{{ mesa.local.nombre }}</div>
            <div class="digit__mesaMeta">
              {{ mesa.local.distrito }} · {{ mesa.electores_habiles ?? '?' }} electores ·
              Personero: {{ mesa.personero ? `${mesa.personero.nombres} ${mesa.personero.apellidos}` : '—' }}
            </div>
          </div>
          <div
            v-else-if="noEncontrada"
            class="digit__noEncontrada"
          >
            La mesa {{ noEncontrada }} no está en el catálogo.
          </div>
        </div>

        <q-separator class="q-my-md" />

        <ActaFormulario
          v-if="mesa"
          ref="formRef"
          :mesa="mesa"
          :en-cola="cola.porMesa[mesa.numero] ?? null"
          :candidatos="catalogo.candidatos"
          :estados="catalogo.estados"
          :guardando="guardando"
          modo="oficina"
          @guardar="guardar"
        />
        <div
          v-else
          class="digit__vacio"
        >
          <q-icon
            name="keyboard"
            size="40px"
          />
          <p>Escriba el número de mesa y presione Enter.</p>
          <p class="digit__progreso">
            {{ registradas }} de {{ catalogo.mesas.length }} mesas con acta en el catálogo local.
          </p>
        </div>
      </AppCard>

      <AppCard class="digit__panel digit__recientes">
        <h2 class="digit__h2">Registradas en esta sesión</h2>
        <div
          v-if="!recientes.length"
          class="digit__vacioLista"
        >
          Aún nada.
        </div>
        <div
          v-for="r in recientes"
          :key="r.id"
          class="digit__item"
          @click="reabrir(r.mesa)"
        >
          <div class="digit__itemTop">
            <b class="text-mono">{{ r.mesa }}</b>
            <AppChip
              :status="r.chip"
              :label="r.etiqueta"
            />
          </div>
          <div class="digit__itemVotos text-mono">
            {{ Object.entries(r.votos).map(([k, v]) => `${k} ${v}`).join(' · ') }}
          </div>
          <div
            v-if="r.mensaje"
            class="digit__itemMsg"
          >
            {{ r.mensaje }}
          </div>
        </div>
      </AppCard>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'
import { Notify } from 'quasar'
import AppButton from '@/components/AppButton.vue'
import AppCard from '@/components/AppCard.vue'
import AppChip from '@/components/AppChip.vue'
import AppPageHeader from '@/components/AppPageHeader.vue'
import { useCatalogoStore } from '@/stores/catalogo-store'
import { useColaStore } from '@/stores/cola-store'
import ActaFormulario from './ActaFormulario.vue'

const catalogo = useCatalogoStore()
const cola = useColaStore()

const numero = ref('')
const mesa = ref(null)
const noEncontrada = ref('')
const guardando = ref(false)
const recientes = ref([])
const mesaInput = ref()
const formRef = ref()

const registradas = computed(() => catalogo.mesas.filter((m) => m.acta).length)

onMounted(async () => {
  cola.iniciarAutoSync()
  try {
    await catalogo.cargar()
  } catch {
    Notify.create({ type: 'warning', message: 'No se pudo descargar el catálogo de mesas.' })
  }
  mesaInput.value?.focus()
})

function abrir () {
  const n = numero.value.replace(/\D/g, '').padStart(6, '0')
  if (n === '000000') return
  numero.value = n
  mesa.value = catalogo.mesaPorNumero[n] ?? null
  noEncontrada.value = mesa.value ? '' : n
}

function reabrir (n) {
  numero.value = n
  abrir()
}

const CHIP = {
  ok: ['positive', 'Guardada'],
  sin_cambios: ['info', 'Sin cambios'],
  encolada: ['warning', 'En cola'],
  conflicto: ['negative', 'Conflicto'],
  invalido: ['negative', 'Rechazada'],
  no_autorizado: ['negative', 'No autorizada']
}

async function guardar (acta) {
  guardando.value = true
  try {
    const r = await cola.registrar({ ...acta, origen: 'oficina' })
    const [chip, etiqueta] = CHIP[r.resultado] ?? ['warning', r.resultado]
    recientes.value.unshift({ id: Date.now(), mesa: acta.mesa, votos: acta.votos, chip, etiqueta, mensaje: ['ok', 'sin_cambios'].includes(r.resultado) ? '' : r.mensaje })
    recientes.value = recientes.value.slice(0, 30)

    if (['ok', 'sin_cambios', 'encolada'].includes(r.resultado)) {
      Notify.create({ type: r.resultado === 'encolada' ? 'warning' : 'positive', message: r.mensaje, timeout: 1800, position: 'top-right' })
      mesa.value = null
      numero.value = ''
      await nextTick()
      mesaInput.value?.focus()
    } else {
      formRef.value?.mostrarError(r.mensaje)
    }
  } catch {
    formRef.value?.mostrarError('No se pudo guardar el acta. Intente de nuevo.')
  } finally {
    guardando.value = false
  }
}
</script>

<style lang="scss" scoped>
.digit__layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 320px;
  gap: 16px;
  align-items: start;
}

.digit__panel {
  padding: 20px;
}

.digit__buscar {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}

.digit__mesaLabel {
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--app-ink-2);
}

.digit__mesaInput {
  width: 170px;
  height: 56px;
  padding: 0 14px;
  border: 2px solid var(--app-border-control);
  border-radius: 12px;
  background: var(--app-surface);
  color: var(--app-ink);
  font-family: $font-mono;
  font-size: 28px;
  font-weight: 700;
  letter-spacing: 2px;
  outline: none;

  &:focus {
    border-color: var(--q-primary);
    box-shadow: 0 0 0 3px rgba($primary, 0.25);
  }
}

.digit__mesaInfo {
  min-width: 0;
}

.digit__mesaLocal {
  font-size: 16px;
  font-weight: 700;
  color: var(--app-ink);
}

.digit__mesaMeta {
  font-size: 12.5px;
  color: var(--app-ink-2);
}

.digit__noEncontrada {
  color: var(--app-ink-negative);
  font-weight: 600;
}

.digit__vacio {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 40px 0;
  color: var(--app-ink-2);

  p {
    margin: 8px 0 0;
  }
}

.digit__progreso {
  font-size: 12px;
}

.digit__h2 {
  margin: 0 0 12px;
  font-size: 14px;
  font-weight: 700;
  line-height: 1.3;
  color: var(--app-ink);
}

.digit__recientes {
  max-height: calc(100vh - 200px);
  overflow-y: auto;
}

.digit__vacioLista {
  font-size: 13px;
  color: var(--app-ink-2);
}

.digit__item {
  padding: 10px 0;
  border-bottom: 1px solid var(--app-border-subtle);
  cursor: pointer;
}

.digit__itemTop {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.digit__itemVotos {
  margin-top: 4px;
  font-size: 12px;
  color: var(--app-ink-2);
}

.digit__itemMsg {
  margin-top: 4px;
  font-size: 12px;
  color: var(--app-ink-negative);
}

.digit__cola {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 4px 2px 10px;
  border-radius: 999px;
  background: var(--app-tint-warning);
  color: var(--app-ink-warning);
  font-size: 12.5px;
  font-weight: 600;
}

.text-mono {
  font-family: $font-mono;
}

@media (max-width: 1000px) {
  .digit__layout {
    grid-template-columns: 1fr;
  }
}
</style>
