<template>
  <div class="app-list-page">
    <AppPageHeader
      title="Locales y coordinadores"
      :subtitle="`${conCoordinador} de ${filas.length} locales con coordinador`"
    />

    <AppFilterBar
      v-model:search="buscar"
      search-placeholder="Buscar local, distrito o coordinador…"
      :refreshing="cargando"
      :on-refresh="cargar"
    >
      <AppFilterPill
        v-model="soloSin"
        label="Mostrar"
        :options="[{ label: 'Todos', value: false }, { label: 'Sin coordinador', value: true }]"
      />
    </AppFilterBar>

    <AppTable
      v-model:pagination="paginacion"
      :rows="visibles"
      :columns="columnas"
      :loading="cargando"
      row-key="id"
    >
      <template #body-cell-coordinador="p">
        <q-td :props="p">
          <template v-if="p.row.coordinador">
            {{ p.row.coordinador }}
            <span
              v-if="p.row.coordinador_celular"
              class="text-mono locales__tel"
            >{{ p.row.coordinador_celular }}</span>
          </template>
          <AppChip
            v-else
            status="warning"
            label="Sin coordinador"
          />
        </q-td>
      </template>
      <template #body-cell-acciones="p">
        <q-td :props="p">
          <q-btn
            flat
            dense
            :round="Boolean(p.row.coordinador)"
            size="sm"
            :icon="p.row.coordinador ? 'edit' : 'person_add'"
            :label="p.row.coordinador ? undefined : 'Asignar'"
            :aria-label="p.row.coordinador ? 'Cambiar coordinador' : 'Asignar coordinador'"
            @click="asignar(p.row)"
          >
            <q-tooltip v-if="p.row.coordinador">Cambiar coordinador</q-tooltip>
          </q-btn>
          <q-btn
            v-if="p.row.coordinador_persona_id"
            flat
            dense
            round
            size="sm"
            icon="key"
            color="primary"
            aria-label="Usuario y clave"
            @click="verAcceso(p.row.coordinador_persona_id)"
          >
            <q-tooltip>Usuario y clave · enviar por WhatsApp</q-tooltip>
          </q-btn>
          <q-btn
            v-if="p.row.coordinador"
            flat
            dense
            round
            size="sm"
            icon="person_remove"
            color="negative"
            aria-label="Quitar coordinador"
            @click="quitar(p.row)"
          />
        </q-td>
      </template>
    </AppTable>

    <AppDialog
      v-model="dialogo"
      :title="`Coordinador · ${localSel?.nombre ?? ''}`"
      size="md"
    >
      <PersonaForm
        v-if="dialogo"
        ref="formRef"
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
import { computed, onMounted, ref } from 'vue'
import { Dialog, Notify } from 'quasar'
import AppButton from '@/components/AppButton.vue'
import AppChip from '@/components/AppChip.vue'
import AppDialog from '@/components/AppDialog.vue'
import AppFilterBar from '@/components/AppFilterBar.vue'
import AppFilterPill from '@/components/AppFilterPill.vue'
import AppPageHeader from '@/components/AppPageHeader.vue'
import AppTable from '@/components/AppTable.vue'
import AsignacionService from '@/services/AsignacionService'
import DashboardService from '@/services/DashboardService'
import AccesoDialog from '@/modules/Accesos/AccesoDialog.vue'
import PersonaForm from './PersonaForm.vue'

const filas = ref([])
const cargando = ref(false)
const buscar = ref('')
const soloSin = ref(false)
const paginacion = ref({ page: 1, rowsPerPage: 15 })
const dialogo = ref(false)
const localSel = ref(null)
const guardando = ref(false)
const formRef = ref()

const columnas = [
  { name: 'distrito', label: 'Distrito', field: 'distrito', align: 'left', sortable: true },
  { name: 'codigo', label: 'Cód. ONPE', field: 'codigo_onpe', align: 'left', classes: 'text-mono' },
  { name: 'nombre', label: 'Local de votación', field: 'nombre', align: 'left', sortable: true },
  { name: 'mesas', label: 'Mesas', field: 'rango_mesas', align: 'left', classes: 'text-mono' },
  { name: 'personeros', label: 'Personeros', field: (r) => `${r.mesas_con_personero}/${r.mesas}`, align: 'right', classes: 'text-mono' },
  { name: 'coordinador', label: 'Coordinador', field: 'coordinador', align: 'left', sortable: true },
  { name: 'acciones', label: '', field: 'id', align: 'right', style: 'white-space: nowrap' }
]

const conCoordinador = computed(() => filas.value.filter((f) => f.coordinador).length)
const visibles = computed(() => {
  const q = buscar.value.trim().toLowerCase()
  return filas.value
    .filter((f) => !soloSin.value || !f.coordinador)
    .filter((f) => !q || [f.nombre, f.distrito, f.coordinador].some((v) => v?.toLowerCase().includes(q)))
})

async function cargar () {
  cargando.value = true
  try {
    filas.value = (await DashboardService.resumen()).locales
  } finally {
    cargando.value = false
  }
}
onMounted(cargar)

function asignar (local) {
  localSel.value = local
  dialogo.value = true
}

async function guardar (persona) {
  guardando.value = true
  try {
    const r = await AsignacionService.coordinador(localSel.value.id, persona)
    Notify.create({ type: 'positive', message: 'Coordinador asignado.' })
    dialogo.value = false
    // Recién asignado: mostrar su acceso para enviárselo de una vez.
    verAcceso(r.persona_id, r.acceso)
    await cargar()
  } catch (e) {
    formRef.value?.errorServidor(e)
  } finally {
    guardando.value = false
  }
}

// ── Acceso (usuario y clave) ──
const dialogoAcceso = ref(false)
const acceso = ref({ personaId: null, inicial: null })

function verAcceso (personaId, inicial = null) {
  acceso.value = { personaId, inicial }
  dialogoAcceso.value = true
}

function quitar (local) {
  Dialog.create({
    title: 'Quitar coordinador',
    message: `¿Quitar a ${local.coordinador} de ${local.nombre}?`,
    cancel: { flat: true, label: 'Cancelar' },
    ok: { color: 'negative', label: 'Quitar' }
  }).onOk(async () => {
    await AsignacionService.quitarCoordinador(local.id)
    await cargar()
  })
}
</script>

<style lang="scss" scoped>
.locales__tel {
  margin-left: 6px;
  font-size: 11.5px;
  color: var(--app-ink-2);
}

:deep(.text-mono) {
  font-family: $font-mono;
}
</style>
