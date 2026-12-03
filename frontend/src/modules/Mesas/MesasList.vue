<template>
  <div class="app-list-page">
    <AppPageHeader
      title="Mesas y actas"
      :subtitle="`${pagination.rowsNumber} ${pagination.rowsNumber === 1 ? 'mesa' : 'mesas'}`"
    />

    <AppFilterBar
      v-model:search="search"
      search-placeholder="N° de mesa, local, DNI o nombre (personero o coordinador)…"
      :refreshing="loading"
      :on-refresh="recargar"
    >
      <AppFilterPill
        v-model="distritoId"
        label="Distrito"
        :options="opcionesDistrito"
      />
      <AppFilterPill
        v-model="situacion"
        label="Situación"
        :options="opcionesSituacion"
      />
    </AppFilterBar>

    <AppTable
      ref="tableRef"
      v-model:pagination="pagination"
      :rows="rows"
      :columns="columns"
      :loading="loading"
      :filter="filter"
      @request="onRequest"
    >
      <template #body-cell-coordinador="p">
        <q-td :props="p">
          <template v-if="p.row.coordinador">
            <span :class="{ mesas__match: coincide(p.row.coordinador) }">
              {{ p.row.coordinador.nombres }} {{ p.row.coordinador.apellidos }}
            </span>
            <span class="text-mono mesas__dni">{{ p.row.coordinador.dni }}</span>
          </template>
          <span
            v-else
            class="mesas__sin"
          >Sin coordinador</span>
        </q-td>
      </template>
      <template #body-cell-personero="p">
        <q-td :props="p">
          <template v-if="p.row.personero">
            <span :class="{ mesas__match: coincide(p.row.personero) }">
              {{ p.row.personero.nombres }} {{ p.row.personero.apellidos }}
            </span>
            <span class="text-mono mesas__dni">{{ p.row.personero.dni }}</span>
          </template>
          <span
            v-else
            class="mesas__sin"
          >Sin personero</span>
          <q-btn
            v-if="p.row.personero && userStore.hasPermission('personeros.gestionar')"
            flat
            dense
            round
            size="sm"
            icon="key"
            aria-label="Ver acceso del personero"
            @click="verAcceso(p.row.personero.id)"
          >
            <q-tooltip>Usuario y clave</q-tooltip>
          </q-btn>
          <q-btn
            v-if="userStore.hasPermission('personeros.gestionar')"
            flat
            dense
            round
            size="sm"
            :icon="p.row.personero ? 'edit' : 'person_add'"
            :aria-label="p.row.personero ? 'Cambiar personero' : 'Asignar personero'"
            @click="asignar(p.row)"
          />
        </q-td>
      </template>
      <template #body-cell-situacion="p">
        <q-td :props="p">
          <AppChip
            :status="p.row.acta ? estadoChip(p.row.situacion) : 'warning'"
            :label="p.row.situacion"
          />
        </q-td>
      </template>
    </AppTable>

    <AppDialog
      v-model="dialogo"
      :title="`Personero · mesa ${mesaSel?.numero ?? ''}`"
      size="md"
    >
      <PersonaForm
        v-if="dialogo"
        ref="formRef"
        :inicial="mesaSel?.personero"
        @guardar="guardar"
      />
      <template #actions>
        <AppButton
          flat
          label="Cancelar"
          @click="dialogo = false"
        />
        <AppButton
          variant="primary"
          label="Guardar"
          :loading="guardando"
          @click="formRef?.enviar()"
        />
      </template>
    </AppDialog>

    <AccesoDialog
      v-model="dialogoAcceso"
      :persona-id="acceso.personaId"
      :inicial="acceso.inicial"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Notify } from 'quasar'
import AppButton from '@/components/AppButton.vue'
import AppChip from '@/components/AppChip.vue'
import AppDialog from '@/components/AppDialog.vue'
import AccesoDialog from '@/modules/Accesos/AccesoDialog.vue'
import AppFilterBar from '@/components/AppFilterBar.vue'
import AppFilterPill from '@/components/AppFilterPill.vue'
import AppPageHeader from '@/components/AppPageHeader.vue'
import AppTable from '@/components/AppTable.vue'
import PersonaForm from '@/modules/Locales/PersonaForm.vue'
import MesaService from '@/services/MesaService'
import { useCatalogoStore } from '@/stores/catalogo-store'
import { useUserStore } from '@/stores/user-store'
import { estadoChip, fechaHora } from '@/utils/formato'

const userStore = useUserStore()
const catalogo = useCatalogoStore()

const columns = computed(() => [
  { name: 'numero', label: 'Mesa', field: 'numero', align: 'left', classes: 'text-mono text-weight-bold' },
  { name: 'distrito', label: 'Distrito', field: (r) => r.local.distrito, align: 'left' },
  { name: 'local', label: 'Local', field: (r) => r.local.nombre, align: 'left', style: 'max-width: 240px; white-space: normal' },
  { name: 'personero', label: 'Personero', field: (r) => r.personero?.dni, align: 'left' },
  { name: 'coordinador', label: 'Coordinador del local', field: (r) => r.coordinador?.dni, align: 'left' },
  { name: 'situacion', label: 'Situación', field: 'situacion', align: 'left' },
  ...catalogo.candidatos.map((c) => ({ name: c.codigo, label: c.codigo, field: (r) => r.acta?.votos?.[c.codigo] ?? '', align: 'right', classes: 'text-mono' })),
  { name: 'emitidos', label: 'Emitidos', field: (r) => r.acta?.total_emitidos ?? '', align: 'right', classes: 'text-mono' },
  { name: 'registro', label: 'Registro', field: (r) => r.acta ? `${fechaHora(r.acta.sincronizado_en)} · ${r.acta.origen}` : '', align: 'left' }
])

const opcionesDistrito = computed(() => [{ label: 'Todos', value: null }, ...catalogo.distritos.map((d) => ({ label: d.nombre, value: d.id }))])
const opcionesSituacion = computed(() => [{ label: 'Todas', value: null }, { label: 'Pendiente', value: 'Pendiente' }, ...catalogo.estados.map((e) => ({ label: e.nombre, value: e.nombre }))])

const tableRef = ref()
const rows = ref([])
const loading = ref(false)
const pagination = ref({ page: 1, rowsPerPage: 20, rowsNumber: 0 })
const distritoId = ref(null)
const situacion = ref(null)

const search = ref('')
const filter = ref('')
let searchTimer
watch(search, (value) => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => { filter.value = value.trim() }, 400)
})
watch([distritoId, situacion], recargar)

/** ¿Esta persona es la que coincide con la búsqueda (DNI o nombre)? */
function coincide (persona) {
  const t = filter.value.toLowerCase()
  if (!t || !persona) return false
  return persona.dni.startsWith(t) || `${persona.nombres} ${persona.apellidos}`.toLowerCase().includes(t)
}

async function onRequest ({ pagination: requested, filter: term }) {
  const { page, rowsPerPage } = requested
  loading.value = true
  try {
    const { data, total } = await MesaService.getData({
      page,
      por_pagina: rowsPerPage,
      q: term || undefined,
      distrito_id: distritoId.value ?? undefined,
      situacion: situacion.value ?? undefined
    })
    rows.value = data
    pagination.value = { ...requested, rowsNumber: total }
  } finally {
    loading.value = false
  }
}

function recargar () {
  pagination.value = { ...pagination.value, page: 1 }
  tableRef.value?.requestServerInteraction()
}

onMounted(async () => {
  catalogo.cargar().catch(() => {})
  tableRef.value.requestServerInteraction()
})

// ── Acceso (usuario y clave) ──
const dialogoAcceso = ref(false)
const acceso = ref({ personaId: null, inicial: null })

function verAcceso (personaId, inicial = null) {
  acceso.value = { personaId, inicial }
  dialogoAcceso.value = true
}

// ── Asignar personero ──
const dialogo = ref(false)
const mesaSel = ref(null)
const guardando = ref(false)
const formRef = ref()

function asignar (mesa) {
  mesaSel.value = mesa
  dialogo.value = true
}

async function guardar (persona) {
  guardando.value = true
  try {
    const r = await MesaService.asignarPersonero(mesaSel.value.id, persona)
    Notify.create({ type: 'positive', message: `Personero asignado a la mesa ${mesaSel.value.numero}.` })
    dialogo.value = false
    verAcceso(r.persona_id, r.acceso)
    tableRef.value.requestServerInteraction()
  } catch (e) {
    formRef.value?.errorServidor(e)
  } finally {
    guardando.value = false
  }
}
</script>

<style lang="scss" scoped>
// Resalta a quién encontró la búsqueda (personero o coordinador del local).
.mesas__match {
  font-weight: 700;
  color: var(--app-brand-soft-ink);
}

.mesas__dni {
  margin-left: 6px;
  font-size: 11.5px;
  color: var(--app-ink-2);
}

.mesas__sin {
  color: var(--app-ink-2);
  font-style: italic;
}

:deep(.text-mono) {
  font-family: $font-mono;
}
</style>
