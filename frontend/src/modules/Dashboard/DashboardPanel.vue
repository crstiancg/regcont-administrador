<template>
  <div :class="['dash', { 'dash--sala': $q.fullscreen.isActive }]">
    <!-- ── Encabezado y filtros ── -->
    <header class="dash__head">
      <div class="dash__titulo">
        <div class="dash__vivo">
          <span :class="['dash__pulso', { 'dash__pulso--off': !autoRefresco }]" />
          {{ autoRefresco ? 'EN VIVO' : 'PAUSADO' }}
          <span class="dash__hace">· actualizado {{ haceCuanto(datos?.generado_en, ahora) }}</span>
        </div>
        <h1 class="dash__h1">
          {{ datos?.proceso?.cargo ?? 'Resultados' }}
        </h1>
        <p class="dash__sub">
          {{ datos?.proceso?.nombre }} · {{ datos?.proceso?.ambito }}
          <template v-if="distritoSel">
            ·
            <span class="dash__filtro">
              Distrito: {{ distritoSel.nombre }}
              <q-btn
                flat
                dense
                round
                size="xs"
                icon="close"
                aria-label="Quitar filtro"
                @click="seleccionar(null)"
              />
            </span>
          </template>
        </p>
      </div>
      <div class="dash__acciones">
        <q-select
          :model-value="distritoId"
          :options="opcionesDistrito"
          emit-value
          map-options
          dense
          outlined
          clearable
          options-dense
          label="Distrito"
          class="dash__select"
          @update:model-value="seleccionar"
        />
        <BuscadorMesa
          v-if="datos"
          :candidatos="datos.candidatos"
        />
        <q-btn
          flat
          round
          :icon="autoRefresco ? 'pause' : 'play_arrow'"
          :aria-label="autoRefresco ? 'Pausar actualización' : 'Reanudar actualización'"
          @click="autoRefresco = !autoRefresco"
        >
          <q-tooltip>{{ autoRefresco ? 'Pausar' : 'Reanudar' }} actualización automática ({{ INTERVALO / 1000 }} s)</q-tooltip>
        </q-btn>
        <q-btn
          flat
          round
          icon="refresh"
          :loading="cargando"
          aria-label="Actualizar ahora"
          @click="cargar"
        />
        <q-btn
          flat
          round
          :icon="$q.fullscreen.isActive ? 'fullscreen_exit' : 'tv'"
          aria-label="Modo sala de monitoreo"
          @click="modoSala"
        >
          <q-tooltip>Modo sala (pantalla completa, oscuro)</q-tooltip>
        </q-btn>
      </div>
    </header>

    <div
      v-if="error && !datos"
      class="dash__error"
    >
      <q-icon
        name="cloud_off"
        size="22px"
      />
      {{ error }}
    </div>

    <template v-if="datos">
      <!-- ── Fila 1: KPIs ── -->
      <section class="dash__kpis">
        <AppCard class="dash__kpi dash__kpi--avance">
          <div class="dash__kpiLabel">Actas computadas</div>
          <div class="dash__kpiValor">
            {{ num(t.actas_computadas) }}<span class="dash__kpiDe"> / {{ num(t.mesas_onpe) }}</span>
          </div>
          <q-linear-progress
            :value="t.pct_avance / 100"
            :buffer="t.pct_registro / 100"
            rounded
            size="8px"
            color="blue-grey-6"
            track-color="grey-4"
            class="q-mt-sm"
          />
          <div class="dash__kpiPie">
            <b>{{ pct(t.pct_avance) }}</b> de avance · {{ num(t.observadas_anuladas) }} observadas/anuladas
          </div>
        </AppCard>

        <KpiCandidato
          v-for="c in datos.candidatos"
          :key="c.codigo"
          :candidato="c"
          :votos="t.votos[c.codigo]"
          :porcentaje="t.pct_votos[c.codigo]"
          :primera-vuelta="t.primera_vuelta.pct_votos[c.codigo]"
          :lider="t.ganador === c.codigo"
        />

        <AppCard class="dash__kpi">
          <div class="dash__kpiLabel">Ventaja</div>
          <div
            class="dash__kpiValor"
            :style="{ color: t.ganador ? colorDe(t.ganador) : undefined }"
          >
            {{ t.ganador ? `+${num(t.ventaja)}` : '—' }}
          </div>
          <div class="dash__kpiPie">
            <template v-if="t.ganador">
              votos a favor de <b>{{ t.ganador }}</b> · {{ pct(t.validos ? t.ventaja / t.validos * 100 : 0) }} de los válidos
            </template>
            <template v-else>
              Empate o sin actas
            </template>
          </div>
        </AppCard>

        <AppCard class="dash__kpi">
          <div class="dash__kpiLabel">Participación</div>
          <div class="dash__kpiValor">{{ pct(t.pct_participacion) }}</div>
          <div class="dash__kpiPie">
            {{ num(t.emitidos) }} emitidos · {{ num(t.blancos) }} blancos · {{ num(t.nulos) }} nulos
          </div>
        </AppCard>
      </section>

      <!-- ── Fila 2: mapa + barras ── -->
      <section class="dash__grid dash__grid--2">
        <AppCard class="dash__panel">
          <div class="dash__panelHead">
            <h2>Ganador por distrito</h2>
            <span class="dash__hint">Intensidad = margen · clic para filtrar</span>
          </div>
          <MapaDistritos
            :distritos="datos.distritos"
            :candidatos="datos.candidatos"
            :seleccionado="distritoId"
            height="440px"
            @seleccionar="seleccionar"
          />
        </AppCard>
        <AppCard class="dash__panel">
          <div class="dash__panelHead">
            <h2>Distribución del voto por distrito</h2>
            <span class="dash__hint">% de votos válidos · clic para filtrar</span>
          </div>
          <BarrasDistritos
            :distritos="datos.distritos"
            :candidatos="datos.candidatos"
            :seleccionado="distritoId"
            height="440px"
            @seleccionar="seleccionar"
          />
        </AppCard>
      </section>

      <!-- ── Fila 3: estado de actas, curva y organización ── -->
      <section class="dash__grid dash__grid--3">
        <AppCard class="dash__panel">
          <div class="dash__panelHead">
            <h2>Estado de las actas</h2>
          </div>
          <EstadoActas
            :estados="datos.estados"
            :avance="t.pct_avance"
            height="270px"
          />
        </AppCard>
        <AppCard class="dash__panel">
          <div class="dash__panelHead">
            <h2>Ritmo del conteo</h2>
            <span class="dash__hint">Actas computadas acumuladas por hora</span>
          </div>
          <CurvaAvance
            v-if="datos.linea_tiempo.length"
            :serie="datos.linea_tiempo"
            :meta="t.mesas_onpe"
            height="270px"
          />
          <div
            v-else
            class="dash__vacio"
          >
            Aún no hay actas computadas.
          </div>
        </AppCard>
        <AppCard class="dash__panel">
          <div class="dash__panelHead">
            <h2>Organización de personeros</h2>
          </div>
          <div class="dash__org">
            <div
              v-for="o in organizacion"
              :key="o.label"
              class="dash__orgItem"
            >
              <div class="dash__orgTop">
                <span>{{ o.label }}</span>
                <b>{{ pct(o.pct) }}</b>
              </div>
              <q-linear-progress
                :value="o.pct / 100"
                rounded
                size="10px"
                :color="o.pct >= 90 ? 'positive' : o.pct >= 70 ? 'warning' : 'negative'"
                track-color="grey-4"
              />
              <div class="dash__orgPie">{{ o.detalle }}</div>
            </div>
          </div>
        </AppCard>
      </section>

      <!-- ── Fila 4: tabla por distrito ── -->
      <AppCard class="dash__panel">
        <div class="dash__panelHead">
          <h2>Resumen por distrito</h2>
          <span class="dash__hint">Clic en una fila para filtrar todo el tablero</span>
        </div>
        <TablaDistritos
          :distritos="datos.distritos"
          :candidatos="datos.candidatos"
          :seleccionado="distritoId"
          @seleccionar="seleccionar"
        />
      </AppCard>

      <!-- ── Fila 5: locales ── -->
      <AppCard class="dash__panel">
        <div class="dash__panelHead">
          <h2>Locales de votación{{ distritoSel ? ` · ${distritoSel.nombre}` : '' }}</h2>
          <span class="dash__hint">{{ datos.locales.length }} locales · ordenados por actas pendientes</span>
        </div>
        <TablaLocales
          :locales="datos.locales"
          :candidatos="datos.candidatos"
        />
      </AppCard>
    </template>

    <div
      v-else-if="cargando"
      class="dash__cargando"
    >
      <q-spinner-dots
        size="40px"
        color="primary"
      />
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useQuasar } from 'quasar'
import AppCard from '@/components/AppCard.vue'
import DashboardService from '@/services/DashboardService'
import { haceCuanto, num, pct } from '@/utils/formato'
import BarrasDistritos from './BarrasDistritos.vue'
import BuscadorMesa from './BuscadorMesa.vue'
import CurvaAvance from './CurvaAvance.vue'
import EstadoActas from './EstadoActas.vue'
import KpiCandidato from './KpiCandidato.vue'
import MapaDistritos from './MapaDistritos.vue'
import TablaDistritos from './TablaDistritos.vue'
import TablaLocales from './TablaLocales.vue'

const INTERVALO = 15000

const $q = useQuasar()
const datos = ref(null)
const cargando = ref(false)
const error = ref('')
const distritoId = ref(null)
const autoRefresco = ref(true)
const ahora = ref(Date.now())

const t = computed(() => datos.value.totales)
const distritoSel = computed(() => datos.value?.distritos.find((d) => d.id === distritoId.value) ?? null)
const opcionesDistrito = computed(() => (datos.value?.distritos ?? []).map((d) => ({ label: d.nombre, value: d.id })))
const colorDe = (codigo) => datos.value?.candidatos.find((c) => c.codigo === codigo)?.color

const organizacion = computed(() => [
  {
    label: 'Mesas con personero',
    pct: t.value.pct_cobertura_personeros,
    detalle: `${num(t.value.mesas_con_personero)} de ${num(t.value.mesas_onpe)} mesas ONPE`
  },
  {
    label: 'Locales con coordinador',
    pct: t.value.pct_cobertura_coordinadores,
    detalle: `${num(t.value.locales_con_coordinador)} de ${num(t.value.locales)} locales`
  },
  {
    label: 'Mesas en catálogo',
    pct: t.value.mesas_onpe ? Math.min(100, t.value.mesas_catalogo / t.value.mesas_onpe * 100) : 0,
    detalle: `${num(t.value.mesas_catalogo)} de ${num(t.value.mesas_onpe)} cargadas`
  }
])

let pedido = 0
async function cargar () {
  const id = ++pedido
  cargando.value = true
  try {
    const respuesta = await DashboardService.resumen({ distrito_id: distritoId.value })
    // Si el usuario cambió el filtro mientras tanto, esta respuesta ya no sirve.
    if (id === pedido) {
      datos.value = respuesta
      error.value = ''
    }
  } catch (e) {
    if (id === pedido) error.value = e.response ? 'No se pudo cargar el dashboard.' : 'Sin conexión con el servidor. Se reintentará automáticamente.'
  } finally {
    if (id === pedido) cargando.value = false
  }
}

function seleccionar (id) {
  distritoId.value = id ?? null
}
watch(distritoId, cargar)

function modoSala () {
  if ($q.fullscreen.isActive) {
    $q.fullscreen.exit()
  } else {
    $q.dark.set(true)
    $q.fullscreen.request()
  }
}

let timerDatos
let timerReloj
onMounted(() => {
  cargar()
  timerDatos = setInterval(() => {
    if (autoRefresco.value && !document.hidden) cargar()
  }, INTERVALO)
  timerReloj = setInterval(() => { ahora.value = Date.now() }, 1000)
})
onBeforeUnmount(() => {
  clearInterval(timerDatos)
  clearInterval(timerReloj)
})
</script>

<style lang="scss" scoped>
.dash {
  display: flex;
  flex-direction: column;
  gap: 18px;
  padding: 24px 32px 40px;

  &--sala {
    padding: 18px 24px;
  }
}

.dash__head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.dash__vivo {
  display: flex;
  align-items: center;
  gap: 7px;
  font-family: $font-mono;
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 1.2px;
  color: var(--app-ink-2);
}

.dash__pulso {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #16a34a;
  box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.6);
  animation: pulso 1.8s infinite;

  &--off {
    background: #94a3b8;
    animation: none;
  }
}

@keyframes pulso {
  70% { box-shadow: 0 0 0 8px rgba(22, 163, 74, 0); }
  100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
}

.dash__hace {
  letter-spacing: 0;
  font-weight: 400;
}

.dash__h1 {
  margin: 6px 0 2px;
  font-size: 24px;
  font-weight: 800;
  letter-spacing: -0.6px;
  line-height: 1.15;
  color: var(--app-ink);
}

.dash__sub {
  margin: 0;
  font-size: 13px;
  color: var(--app-ink-2);
}

.dash__filtro {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  padding: 0 4px 0 10px;
  border-radius: 999px;
  background: var(--app-brand-soft);
  color: var(--app-brand-soft-ink);
  font-weight: 700;
}

.dash__acciones {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.dash__select {
  min-width: 180px;
}

.dash__kpis {
  display: grid;
  grid-template-columns: 1.1fr repeat(2, 1.2fr) 1fr 1fr;
  gap: 14px;
}

.dash__kpi {
  padding: 18px 20px 16px;
}

.dash__kpiLabel {
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.5px;
  text-transform: uppercase;
  color: var(--app-ink-2);
}

.dash__kpiValor {
  margin-top: 12px;
  font-size: 32px;
  font-weight: 800;
  letter-spacing: -1px;
  line-height: 1;
  color: var(--app-ink);
}

.dash__kpiDe {
  font-size: 16px;
  font-weight: 600;
  letter-spacing: 0;
  color: var(--app-ink-2);
}

.dash__kpiPie {
  margin-top: 10px;
  font-size: 12px;
  color: var(--app-ink-2);
}

.dash__grid {
  display: grid;
  gap: 14px;

  &--2 {
    grid-template-columns: 1fr 1fr;
  }

  &--3 {
    grid-template-columns: 1fr 1.4fr 1fr;
  }
}

.dash__panel {
  padding: 16px 18px;
  min-width: 0;
}

.dash__panelHead {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 8px;

  h2 {
    margin: 0;
    font-size: 14px;
    font-weight: 700;
    line-height: 1.3;
    color: var(--app-ink);
  }
}

.dash__hint {
  font-size: 11.5px;
  color: var(--app-ink-2);
}

.dash__org {
  display: flex;
  flex-direction: column;
  gap: 22px;
  padding: 10px 4px;
}

.dash__orgTop {
  display: flex;
  justify-content: space-between;
  margin-bottom: 6px;
  font-size: 13px;
  color: var(--app-ink);
}

.dash__orgPie {
  margin-top: 4px;
  font-size: 11.5px;
  color: var(--app-ink-2);
}

.dash__vacio,
.dash__cargando {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 240px;
  color: var(--app-ink-2);
  font-size: 13px;
}

.dash__error {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 16px;
  border-radius: 10px;
  background: var(--app-tint-warning);
  color: var(--app-ink-warning);
}

@media (max-width: 1400px) {
  .dash__kpis {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media (max-width: 1100px) {
  .dash__grid--2,
  .dash__grid--3 {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 700px) {
  .dash {
    padding: 16px;
  }

  .dash__kpis {
    grid-template-columns: 1fr;
  }
}
</style>
