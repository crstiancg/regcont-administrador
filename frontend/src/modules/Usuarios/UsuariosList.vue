<template>
  <div class="app-list-page">
    <AppPageHeader
      title="Usuarios"
      subtitle="Personal de oficina. Coordinadores y personeros se crean al asignarlos en Locales y Mesas."
    >
      <template #actions>
        <AppButton
          variant="primary"
          icon="person_add"
          label="Nuevo usuario"
          @click="nuevo"
        />
      </template>
    </AppPageHeader>

    <AppFilterBar
      v-model:search="search"
      search-placeholder="Nombre, usuario, DNI o correo…"
      :refreshing="loading"
      :on-refresh="recargar"
    >
      <AppFilterPill
        v-model="tipo"
        label="Tipo"
        :options="[{ label: 'Todos', value: null }, { label: 'Oficina', value: 'oficina' }, { label: 'Campo', value: 'campo' }]"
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
      <template #body-cell-name="p">
        <q-td :props="p">
          <div class="usuarios__nombre">{{ p.row.name }}</div>
          <div class="text-mono usuarios__usuario">{{ p.row.usuario }}</div>
        </q-td>
      </template>
      <template #body-cell-roles="p">
        <q-td :props="p">
          <span
            v-for="r in p.row.roles"
            :key="r"
            :class="['usuarios__rol', `usuarios__rol--${r}`]"
          >{{ ETIQUETA_ROL[r] ?? r }}</span>
        </q-td>
      </template>
      <template #body-cell-activo="p">
        <q-td :props="p">
          <AppChip
            :status="p.row.activo ? 'positive' : 'negative'"
            :label="p.row.activo ? 'Activo' : 'Inactivo'"
          />
        </q-td>
      </template>
      <template #body-cell-acciones="p">
        <q-td :props="p">
          <q-btn
            flat
            dense
            round
            size="sm"
            icon="key"
            color="primary"
            aria-label="Usuario y clave"
            @click="verAcceso(p.row)"
          >
            <q-tooltip>Usuario y clave · enviar por WhatsApp</q-tooltip>
          </q-btn>
          <q-btn
            v-if="!p.row.es_campo || p.row.rol_oficina"
            flat
            dense
            round
            size="sm"
            icon="edit"
            aria-label="Editar usuario"
            @click="editar(p.row)"
          >
            <q-tooltip>Editar</q-tooltip>
          </q-btn>
        </q-td>
      </template>
    </AppTable>

    <AppDialog
      v-model="dialogo"
      :title="seleccionado ? `Editar · ${seleccionado.name}` : 'Nuevo usuario'"
    >
      <UsuarioForm
        v-if="dialogo"
        ref="formRef"
        :inicial="seleccionado"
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
          :label="seleccionado ? 'Guardar' : 'Crear usuario'"
          :loading="guardando"
          @click="formRef?.enviar()"
        />
      </template>
    </AppDialog>

    <AccesoDialog
      v-model="dialogoAcceso"
      :persona-id="acceso.personaId"
      :usuario-id="acceso.usuarioId"
      :inicial="acceso.inicial"
    />
  </div>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue'
import { Notify } from 'quasar'
import AppButton from '@/components/AppButton.vue'
import AppChip from '@/components/AppChip.vue'
import AppDialog from '@/components/AppDialog.vue'
import AppFilterBar from '@/components/AppFilterBar.vue'
import AppFilterPill from '@/components/AppFilterPill.vue'
import AppPageHeader from '@/components/AppPageHeader.vue'
import AppTable from '@/components/AppTable.vue'
import AccesoDialog from '@/modules/Accesos/AccesoDialog.vue'
import UsuarioService from '@/services/UsuarioService'
import { haceCuanto } from '@/utils/formato'
import { ETIQUETA_ROL } from './roles'
import UsuarioForm from './UsuarioForm.vue'

const columns = [
  { name: 'name', label: 'Nombre', field: 'name', align: 'left' },
  { name: 'roles', label: 'Rol', field: (r) => r.roles.join(', '), align: 'left' },
  { name: 'celular', label: 'Celular', field: (r) => r.celular ?? '—', align: 'left', classes: 'text-mono' },
  { name: 'ultimo', label: 'Último ingreso', field: (r) => r.ultimo_ingreso ? haceCuanto(r.ultimo_ingreso) : 'Nunca', align: 'left' },
  { name: 'activo', label: 'Estado', field: 'activo', align: 'left' },
  { name: 'acciones', label: '', field: 'id', align: 'right', style: 'white-space: nowrap' }
]

const tableRef = ref()
const rows = ref([])
const loading = ref(false)
const pagination = ref({ page: 1, rowsPerPage: 20, rowsNumber: 0 })
const tipo = ref('oficina')
const search = ref('')
const filter = ref('')
let searchTimer
watch(search, (value) => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => { filter.value = value.trim() }, 400)
})
watch(tipo, recargar)
onMounted(() => tableRef.value.requestServerInteraction())

async function onRequest ({ pagination: requested, filter: term }) {
  const { page, rowsPerPage } = requested
  loading.value = true
  try {
    const { data, total } = await UsuarioService.getData({ page, por_pagina: rowsPerPage, q: term || undefined, tipo: tipo.value ?? undefined })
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

// ── Crear / editar ──
const dialogo = ref(false)
const seleccionado = ref(null)
const guardando = ref(false)
const formRef = ref()

function nuevo () {
  seleccionado.value = null
  dialogo.value = true
}

function editar (u) {
  seleccionado.value = u
  dialogo.value = true
}

async function guardar (datos) {
  guardando.value = true
  try {
    if (seleccionado.value) {
      await UsuarioService.actualizar(seleccionado.value.id, datos)
      Notify.create({ type: 'positive', message: 'Usuario actualizado.' })
    } else {
      const r = await UsuarioService.crear(datos)
      Notify.create({ type: 'positive', message: `Usuario ${r.usuario.usuario} creado.` })
      verAcceso(r.usuario, r.acceso)
    }
    dialogo.value = false
    recargar()
  } catch (e) {
    formRef.value?.errorServidor(e)
  } finally {
    guardando.value = false
  }
}

// ── Acceso (usuario y clave) ──
const dialogoAcceso = ref(false)
const acceso = ref({ personaId: null, usuarioId: null, inicial: null })

function verAcceso (u, inicial = null) {
  acceso.value = { personaId: u.persona_id, usuarioId: u.persona_id ? null : u.id, inicial }
  dialogoAcceso.value = true
}
</script>

<style lang="scss" scoped>
.usuarios__nombre {
  font-weight: 600;
  color: var(--app-ink);
}

.usuarios__usuario {
  font-size: 12px;
  color: var(--app-ink-2);
}

.usuarios__rol {
  display: inline-block;
  margin-right: 4px;
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 11.5px;
  font-weight: 600;
  background: var(--app-page);
  color: var(--app-ink-2);
  border: 1px solid var(--app-border-subtle);

  &--administrador {
    background: var(--app-brand-soft);
    color: var(--app-brand-soft-ink);
    border-color: transparent;
  }
}

:deep(.text-mono) {
  font-family: $font-mono;
}
</style>
