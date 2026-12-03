<template>
  <div class="tabla-dist">
    <q-markup-table
      flat
      dense
      class="tabla-dist__tabla"
    >
      <thead>
        <tr>
          <th class="text-left">Distrito</th>
          <th class="text-right">Avance</th>
          <th
            v-for="c in candidatos"
            :key="c.codigo"
            class="text-right"
          >
            {{ c.codigo }}
          </th>
          <th class="text-left">Ganador</th>
          <th class="text-right">vs 1.ª v.</th>
          <th class="text-right">Participación</th>
          <th class="text-right">Personeros</th>
          <th class="text-right">Coordinadores</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="d in distritos"
          :key="d.id"
          :class="['tabla-dist__fila', { 'tabla-dist__fila--sel': seleccionado === d.id }]"
          @click="$emit('seleccionar', seleccionado === d.id ? null : d.id)"
        >
          <td class="text-left text-weight-bold">{{ d.nombre }}</td>
          <td class="text-right">
            <div class="tabla-dist__avance">
              <q-linear-progress
                :value="d.pct_avance / 100"
                rounded
                size="6px"
                color="blue-grey-6"
                track-color="grey-4"
                class="tabla-dist__barra"
              />
              <span class="text-mono">{{ pct(d.pct_avance) }}</span>
            </div>
          </td>
          <td
            v-for="c in candidatos"
            :key="c.codigo"
            class="text-right text-mono"
          >
            {{ pct(d.pct_votos[c.codigo]) }}
          </td>
          <td class="text-left">
            <span
              v-if="d.ganador"
              class="tabla-dist__ganador"
              :style="{ background: colorDe(d.ganador) }"
            >{{ d.ganador }}</span>
            <span
              v-else
              class="text-ink-2"
            >—</span>
          </td>
          <td class="text-right text-mono">
            <template v-if="d.ganador">
              {{ signo(d.pct_votos[d.ganador] - d.primera_vuelta.pct_votos[d.ganador]) }}
            </template>
          </td>
          <td class="text-right text-mono">{{ pct(d.pct_participacion) }}</td>
          <td class="text-right text-mono">{{ num(d.mesas_con_personero) }}/{{ num(d.mesas_onpe) }}</td>
          <td class="text-right text-mono">{{ num(d.locales_con_coordinador) }}/{{ num(d.locales) }}</td>
        </tr>
      </tbody>
    </q-markup-table>
  </div>
</template>

<script setup>
import { num, pct } from '@/utils/formato'

const props = defineProps({
  distritos: { type: Array, required: true },
  candidatos: { type: Array, required: true },
  seleccionado: { type: Number, default: null }
})
defineEmits(['seleccionar'])

const colorDe = (codigo) => props.candidatos.find((c) => c.codigo === codigo)?.color
const signo = (v) => `${v >= 0 ? '+' : ''}${v.toFixed(1)} pts`
</script>

<style lang="scss" scoped>
.tabla-dist {
  overflow-x: auto;
}

.tabla-dist__tabla {
  background: transparent;

  th {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.4px;
    text-transform: uppercase;
    color: var(--app-ink-2);
  }

  td {
    font-size: 12.5px;
    color: var(--app-ink);
  }
}

.tabla-dist__fila {
  cursor: pointer;

  &:hover td {
    background: var(--app-border-subtle);
  }

  &--sel td {
    background: var(--app-brand-soft);
  }
}

.tabla-dist__avance {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
}

.tabla-dist__barra {
  width: 70px;
}

.tabla-dist__ganador {
  display: inline-block;
  padding: 1px 8px;
  border-radius: 6px;
  color: #fff;
  font-size: 11px;
  font-weight: 800;
}

.text-mono {
  font-family: $font-mono;
}

.text-ink-2 {
  color: var(--app-ink-2);
}
</style>
