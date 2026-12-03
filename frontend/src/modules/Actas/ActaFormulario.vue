<template>
  <form
    :class="['acta-form', `acta-form--${modo}`]"
    novalidate
    @submit.prevent="enviar"
  >
    <div
      v-if="mesa.acta || enCola"
      class="acta-form__aviso"
    >
      <q-icon
        name="edit"
        size="16px"
      />
      <span v-if="enCola">Esta mesa tiene un acta en cola ({{ enCola.estado }}). Al guardar se reemplaza.</span>
      <span v-else>Corrigiendo acta ya registrada ({{ mesa.acta.estado }}, versión {{ mesa.acta.version }}).</span>
    </div>

    <div class="acta-form__grid">
      <label
        v-for="(c, i) in candidatos"
        :key="c.codigo"
        class="acta-form__campo acta-form__campo--cand"
        :style="{ '--cand': c.color }"
      >
        <span class="acta-form__label">
          <span class="acta-form__chip">{{ c.codigo }}</span>
          {{ c.nombre }}
        </span>
        <input
          :ref="(el) => (inputs[i] = el)"
          v-model.number="form.votos[c.codigo]"
          class="acta-form__input"
          type="number"
          inputmode="numeric"
          min="0"
          max="1000"
          enterkeyhint="next"
          @keydown.enter.prevent="siguiente(i)"
          @focus="$event.target.select()"
        >
      </label>

      <label
        v-for="(campo, j) in extras"
        :key="campo.clave"
        class="acta-form__campo"
      >
        <span class="acta-form__label">{{ campo.label }}</span>
        <input
          :ref="(el) => (inputs[candidatos.length + j] = el)"
          v-model.number="form[campo.clave]"
          class="acta-form__input"
          type="number"
          inputmode="numeric"
          min="0"
          max="1000"
          enterkeyhint="next"
          @keydown.enter.prevent="siguiente(candidatos.length + j)"
          @focus="$event.target.select()"
        >
      </label>
    </div>

    <div class="acta-form__fila">
      <div class="acta-form__estados">
        <button
          v-for="e in estados"
          :key="e.nombre"
          type="button"
          :class="['acta-form__estado', { 'acta-form__estado--on': form.estado_acta === e.nombre }]"
          :style="{ '--estado': e.color }"
          @click="form.estado_acta = e.nombre"
        >
          {{ e.nombre }}
        </button>
      </div>
    </div>

    <div class="acta-form__fila acta-form__fila--2">
      <label class="acta-form__campo">
        <span class="acta-form__label">Electores hábiles de la mesa</span>
        <input
          v-model.number="form.electores_habiles"
          class="acta-form__input acta-form__input--sm"
          type="number"
          inputmode="numeric"
          min="1"
          max="1000"
          :placeholder="mesa.electores_habiles ?? 'Según el acta'"
        >
      </label>
      <label class="acta-form__campo">
        <span class="acta-form__label">Observaciones</span>
        <input
          v-model="form.observaciones"
          class="acta-form__input acta-form__input--sm acta-form__input--texto"
          type="text"
          maxlength="1000"
          placeholder="Opcional"
        >
      </label>
    </div>

    <div class="acta-form__totales">
      <div><span>Válidos</span><b>{{ validos }}</b></div>
      <div><span>Total emitidos</span><b>{{ emitidos }}</b></div>
      <div><span>Electores</span><b>{{ electores ?? '—' }}</b></div>
    </div>

    <p
      v-if="errorLocal"
      class="acta-form__error"
      role="alert"
    >
      <q-icon
        name="error_outline"
        size="17px"
      />
      {{ errorLocal }}
    </p>

    <AppButton
      variant="primary"
      type="submit"
      class="acta-form__guardar"
      :loading="guardando"
      :disable="guardando"
    >
      <q-icon
        name="save"
        size="18px"
        class="q-mr-sm"
      />
      Guardar acta
      <span
        v-if="modo === 'oficina'"
        class="acta-form__atajo"
      >Ctrl+Enter</span>
    </AppButton>
  </form>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import AppButton from '@/components/AppButton.vue'

const props = defineProps({
  mesa: { type: Object, required: true },
  candidatos: { type: Array, required: true },
  estados: { type: Array, required: true },
  modo: { type: String, default: 'oficina' },
  guardando: { type: Boolean, default: false },
  /** Item de la cola para esta mesa, si existe (se edita en vez del acta del servidor). */
  enCola: { type: Object, default: null }
})
const emit = defineEmits(['guardar'])

const extras = [
  { clave: 'votos_blancos', label: 'Votos en blanco' },
  { clave: 'votos_nulos', label: 'Votos nulos' },
  { clave: 'votos_impugnados', label: 'Votos impugnados' }
]

const inputs = ref([])
const errorLocal = ref('')

function inicial () {
  const fuente = props.enCola ?? props.mesa.acta
  return {
    votos: Object.fromEntries(props.candidatos.map((c) => [c.codigo, fuente?.votos?.[c.codigo] ?? null])),
    votos_blancos: fuente?.votos_blancos ?? null,
    votos_nulos: fuente?.votos_nulos ?? null,
    votos_impugnados: fuente?.votos_impugnados ?? 0,
    estado_acta: fuente?.estado_acta ?? fuente?.estado ?? 'Normal',
    electores_habiles: props.enCola?.electores_habiles ?? null,
    observaciones: fuente?.observaciones ?? ''
  }
}

const form = reactive(inicial())
// Solo al cambiar de mesa: si se reiniciara al cambiar la cola, guardar (que
// escribe en la cola) devolvería el foco al primer casillero en pleno envío.
watch(() => props.mesa.numero, () => {
  Object.assign(form, inicial())
  errorLocal.value = ''
  enfocar()
})

const n = (v) => (Number.isFinite(v) ? v : 0)
const validos = computed(() => props.candidatos.reduce((s, c) => s + n(form.votos[c.codigo]), 0))
const emitidos = computed(() => validos.value + n(form.votos_blancos) + n(form.votos_nulos) + n(form.votos_impugnados))
const electores = computed(() => form.electores_habiles || props.mesa.electores_habiles || null)
const computa = computed(() => props.estados.find((e) => e.nombre === form.estado_acta)?.computa ?? true)

function validar () {
  const campos = [...props.candidatos.map((c) => [c.codigo, form.votos[c.codigo]]), ['blancos', form.votos_blancos], ['nulos', form.votos_nulos]]
  const vacio = campos.find(([, v]) => !Number.isInteger(v) || v < 0)
  if (vacio) return `Complete los votos de ${vacio[0]} (número entero, 0 si no hay).`
  if (!Number.isInteger(n(form.votos_impugnados)) || n(form.votos_impugnados) < 0) return 'Votos impugnados inválidos.'
  if (computa.value && electores.value && emitidos.value > electores.value) {
    return `Total emitidos (${emitidos.value}) supera a los electores hábiles (${electores.value}). Revise el acta o márquela como Observada.`
  }
  return ''
}

function enviar () {
  if (props.guardando) return
  errorLocal.value = validar()
  if (errorLocal.value) return
  emit('guardar', {
    mesa: props.mesa.numero,
    estado_acta: form.estado_acta,
    votos: { ...form.votos },
    votos_blancos: n(form.votos_blancos),
    votos_nulos: n(form.votos_nulos),
    votos_impugnados: n(form.votos_impugnados),
    electores_habiles: form.electores_habiles || null,
    observaciones: form.observaciones?.trim() || null
  })
}

/** Enter pasa al siguiente casillero; en el último, guarda. */
function siguiente (i) {
  const prox = inputs.value[i + 1]
  if (prox) prox.focus()
  else enviar()
}

function enfocar () {
  nextTick(() => inputs.value[0]?.focus())
}

function atajo (e) {
  if (props.modo === 'oficina' && e.ctrlKey && e.key === 'Enter') {
    e.preventDefault()
    enviar()
  }
}
onMounted(() => {
  enfocar()
  window.addEventListener('keydown', atajo)
})
onBeforeUnmount(() => window.removeEventListener('keydown', atajo))

defineExpose({ enfocar, mostrarError: (m) => { errorLocal.value = m } })
</script>

<style lang="scss" scoped>
.acta-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.acta-form__aviso {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  border-radius: 10px;
  background: var(--app-tint-info);
  color: var(--app-ink-info);
  font-size: 12.5px;
}

.acta-form__grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 12px;
}

.acta-form__campo {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;

  &--cand .acta-form__input {
    border-left: 4px solid var(--cand);
  }
}

.acta-form__label {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 600;
  color: var(--app-ink-2);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.acta-form__chip {
  padding: 0 6px;
  border-radius: 5px;
  background: var(--app-ink);
  color: var(--app-surface);
  font-size: 10.5px;
  font-weight: 800;
}

.acta-form__input {
  width: 100%;
  height: 52px;
  padding: 0 14px;
  border: 1px solid var(--app-border-control);
  border-radius: 10px;
  background: var(--app-surface);
  color: var(--app-ink);
  font-family: $font-mono;
  font-size: 24px;
  font-weight: 600;
  text-align: right;
  outline: none;
  transition: border-color 0.15s, box-shadow 0.15s;

  &:hover {
    border-color: var(--app-border-control-hover);
  }

  &:focus {
    border-color: var(--q-primary);
    box-shadow: 0 0 0 3px rgba($primary, 0.25);
  }

  &--sm {
    height: 42px;
    font-size: 16px;
  }

  &--texto {
    font-family: inherit;
    text-align: left;
  }

  &::-webkit-inner-spin-button,
  &::-webkit-outer-spin-button {
    appearance: none;
    margin: 0;
  }
}

.acta-form__fila--2 {
  display: grid;
  grid-template-columns: 1fr 2fr;
  gap: 12px;
}

.acta-form__estados {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.acta-form__estado {
  padding: 8px 14px;
  border: 1px solid var(--app-border-control);
  border-radius: 999px;
  background: var(--app-surface);
  color: var(--app-ink-2);
  font: inherit;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;

  &--on {
    border-color: var(--estado);
    background: var(--estado);
    color: #fff;
  }
}

.acta-form__totales {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  padding: 12px 14px;
  border-radius: 12px;
  background: var(--app-page);

  div {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  span {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: var(--app-ink-2);
  }

  b {
    font-family: $font-mono;
    font-size: 20px;
    color: var(--app-ink);
  }
}

.acta-form__error {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin: 0;
  padding: 10px 12px;
  border-radius: 10px;
  background: var(--app-negative-soft);
  border: 1px solid var(--app-negative-border);
  color: var(--app-ink-negative);
  font-size: 13px;
}

.acta-form__guardar {
  height: 50px;
  font-size: 15px;
}

.acta-form__atajo {
  margin-left: 10px;
  padding: 1px 6px;
  border-radius: 5px;
  background: rgba(0, 0, 0, 0.12);
  font-family: $font-mono;
  font-size: 11px;
}

.acta-form--campo {
  .acta-form__grid {
    grid-template-columns: 1fr 1fr;
  }

  .acta-form__input {
    height: 60px;
    font-size: 28px;
  }

  .acta-form__fila--2 {
    grid-template-columns: 1fr;
  }

  .acta-form__guardar {
    height: 56px;
    font-size: 16px;
  }
}
</style>
