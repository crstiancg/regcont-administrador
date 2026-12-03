<template>
  <div>
    <q-input
      v-model="buscar"
      dense
      outlined
      clearable
      debounce="200"
      placeholder="Buscar local, distrito o coordinador…"
      class="q-mb-sm"
    >
      <template #prepend>
        <q-icon name="search" />
      </template>
    </q-input>
    <q-table
      :rows="locales"
      :columns="columnas"
      :filter="buscar"
      row-key="id"
      flat
      dense
      :rows-per-page-options="[10, 25, 50, 0]"
      :pagination="{ rowsPerPage: 10, sortBy: 'pendientes', descending: true }"
      class="tabla-locales"
    >
      <template #body-cell-avance="p">
        <q-td :props="p">
          <div class="tabla-locales__avance">
            <q-linear-progress
              :value="p.row.mesas ? p.row.actas_computadas / p.row.mesas : 0"
              rounded
              size="6px"
              color="blue-grey-6"
              track-color="grey-4"
              style="width: 60px"
            />
            <span class="text-mono">{{ p.row.actas_registradas }}/{{ p.row.mesas }}</span>
          </div>
        </q-td>
      </template>
      <template #body-cell-coordinador="p">
        <q-td :props="p">
          <span v-if="p.row.coordinador">{{ p.row.coordinador }}
            <a
              v-if="p.row.coordinador_celular"
              :href="`tel:${p.row.coordinador_celular}`"
              class="tabla-locales__tel"
            >{{ p.row.coordinador_celular }}</a>
          </span>
          <AppChip
            v-else
            status="warning"
            label="Sin coordinador"
          />
        </q-td>
      </template>
      <template #body-cell-ganador="p">
        <q-td :props="p">
          <span
            v-if="p.row.ganador"
            class="tabla-locales__ganador"
            :style="{ background: colorDe(p.row.ganador) }"
          >{{ p.row.ganador }}</span>
        </q-td>
      </template>
    </q-table>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import AppChip from '@/components/AppChip.vue'

const props = defineProps({
  locales: { type: Array, required: true },
  candidatos: { type: Array, required: true }
})

const buscar = ref('')
const colorDe = (codigo) => props.candidatos.find((c) => c.codigo === codigo)?.color

const columnas = computed(() => [
  { name: 'distrito', label: 'Distrito', field: 'distrito', align: 'left', sortable: true },
  { name: 'nombre', label: 'Local de votación', field: 'nombre', align: 'left', sortable: true, style: 'max-width: 260px; white-space: normal' },
  { name: 'rango', label: 'Mesas', field: 'rango_mesas', align: 'left', classes: 'text-mono' },
  { name: 'avance', label: 'Actas', field: (r) => r.mesas ? r.actas_registradas / r.mesas : 0, align: 'left', sortable: true },
  { name: 'pendientes', label: 'Pend.', field: (r) => r.mesas - r.actas_registradas, align: 'right', sortable: true, classes: 'text-mono' },
  { name: 'personeros', label: 'Personeros', field: (r) => `${r.mesas_con_personero}/${r.mesas}`, align: 'right', classes: 'text-mono' },
  { name: 'coordinador', label: 'Coordinador', field: 'coordinador', align: 'left', sortable: true },
  ...props.candidatos.map((c) => ({ name: c.codigo, label: c.codigo, field: (r) => r.votos[c.codigo], align: 'right', sortable: true, classes: 'text-mono' })),
  { name: 'ganador', label: '', field: 'ganador', align: 'center' }
])
</script>

<style lang="scss" scoped>
.tabla-locales {
  background: transparent;
}

.tabla-locales__avance {
  display: flex;
  align-items: center;
  gap: 8px;
}

.tabla-locales__tel {
  margin-left: 6px;
  font-family: $font-mono;
  font-size: 11.5px;
  color: var(--app-brand-soft-ink);
}

.tabla-locales__ganador {
  display: inline-block;
  padding: 1px 7px;
  border-radius: 6px;
  color: #fff;
  font-size: 11px;
  font-weight: 800;
}

:deep(.text-mono) {
  font-family: $font-mono;
}
</style>
