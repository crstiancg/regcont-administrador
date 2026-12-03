<template>
  <form
    class="persona-form"
    novalidate
    @submit.prevent="enviar"
  >
    <q-input
      v-model="form.dni"
      label="DNI"
      outlined
      dense
      maxlength="8"
      inputmode="numeric"
      autofocus
      :error="!!errores.dni"
      :error-message="errores.dni"
      :loading="buscando"
      @update:model-value="buscarSiCompleto"
    />
    <div class="persona-form__fila">
      <q-input
        v-model="form.nombres"
        label="Nombres"
        outlined
        dense
        :error="!!errores.nombres"
        :error-message="errores.nombres"
      />
      <q-input
        v-model="form.apellidos"
        label="Apellidos"
        outlined
        dense
        :error="!!errores.apellidos"
        :error-message="errores.apellidos"
      />
    </div>
    <q-input
      v-model="form.celular"
      label="Celular (opcional)"
      outlined
      dense
      maxlength="9"
      inputmode="tel"
      :error="!!errores.celular"
      :error-message="errores.celular"
    />
    <p
      v-if="encontrada"
      class="persona-form__nota"
    >
      Persona ya registrada: se usarán (y actualizarán) sus datos.
    </p>
  </form>
</template>

<script setup>
import { reactive, ref } from 'vue'
import AsignacionService from '@/services/AsignacionService'

const props = defineProps({ inicial: { type: Object, default: null } })
const emit = defineEmits(['guardar'])

const form = reactive({ dni: '', nombres: '', apellidos: '', celular: '', ...(props.inicial ?? {}) })
const errores = reactive({ dni: '', nombres: '', apellidos: '', celular: '' })
const buscando = ref(false)
const encontrada = ref(false)

async function buscarSiCompleto (dni) {
  encontrada.value = false
  if (!/^\d{8}$/.test(dni ?? '')) return
  buscando.value = true
  try {
    const p = await AsignacionService.buscarPersona(dni)
    Object.assign(form, { nombres: p.nombres, apellidos: p.apellidos, celular: p.celular ?? '' })
    encontrada.value = true
  } catch {
    // No existe: se creará al guardar.
  } finally {
    buscando.value = false
  }
}

function validar () {
  errores.dni = /^\d{8}$/.test(form.dni) ? '' : 'El DNI debe tener 8 dígitos.'
  errores.nombres = form.nombres?.trim() ? '' : 'Ingrese los nombres.'
  errores.apellidos = form.apellidos?.trim() ? '' : 'Ingrese los apellidos.'
  errores.celular = !form.celular || /^9\d{8}$/.test(form.celular) ? '' : '9 dígitos, empieza con 9.'
  return !Object.values(errores).some(Boolean)
}

function enviar () {
  if (!validar()) return
  emit('guardar', { dni: form.dni, nombres: form.nombres.trim(), apellidos: form.apellidos.trim(), celular: form.celular || null })
}

/** Errores 422 del servidor → campos. */
function errorServidor (e) {
  Object.entries(e?.response?.data?.errors ?? {}).forEach(([k, v]) => { if (k in errores) errores[k] = v[0] })
}

defineExpose({ enviar, errorServidor })
</script>

<style scoped>
.persona-form {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.persona-form__fila {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.persona-form__nota {
  margin: 0;
  font-size: 12px;
  color: var(--app-ink-2);
}
</style>
