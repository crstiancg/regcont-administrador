<template>
  <form
    class="usuario-form"
    novalidate
    @submit.prevent="enviar"
  >
    <q-input
      v-model="form.name"
      label="Nombre completo"
      outlined
      dense
      autofocus
      :error="!!errores.name"
      :error-message="errores.name"
    />
    <q-input
      v-model="form.usuario"
      label="Usuario (para ingresar)"
      outlined
      dense
      :disable="editando"
      :hint="editando ? 'El usuario no se cambia.' : 'Ej.: rosa.quispe — en minúsculas, sin espacios.'"
      :error="!!errores.usuario"
      :error-message="errores.usuario"
    />
    <div class="usuario-form__fila">
      <q-input
        v-model="form.celular"
        label="Celular"
        outlined
        dense
        maxlength="9"
        inputmode="tel"
        :error="!!errores.celular"
        :error-message="errores.celular"
      />
      <q-input
        v-model="form.email"
        label="Correo (opcional)"
        outlined
        dense
        type="email"
        :error="!!errores.email"
        :error-message="errores.email"
      />
    </div>

    <div class="usuario-form__label">Rol</div>
    <div class="usuario-form__roles">
      <button
        v-for="r in ROLES_OFICINA"
        :key="r.value"
        type="button"
        :class="['usuario-form__rol', { 'usuario-form__rol--activo': form.rol === r.value }]"
        @click="form.rol = r.value"
      >
        <b>{{ r.label }}</b>
        <span>{{ r.descripcion }}</span>
      </button>
    </div>
    <div
      v-if="errores.rol"
      class="usuario-form__error"
    >
      {{ errores.rol }}
    </div>

    <q-toggle
      v-if="editando"
      v-model="form.activo"
      label="Cuenta activa"
      class="q-mt-sm"
    />
    <p
      v-if="!editando"
      class="usuario-form__nota"
    >
      La clave la genera el sistema; al guardar podrás copiarla o enviarla por WhatsApp.
    </p>
  </form>
</template>

<script setup>
import { computed, reactive } from 'vue'
import { ROLES_OFICINA } from './roles'

const props = defineProps({ inicial: { type: Object, default: null } })
const emit = defineEmits(['guardar'])

const editando = computed(() => Boolean(props.inicial?.id))
const form = reactive({
  name: props.inicial?.name ?? '',
  usuario: props.inicial?.usuario ?? '',
  celular: props.inicial?.celular ?? '',
  email: props.inicial?.email ?? '',
  rol: props.inicial?.rol_oficina ?? 'digitador',
  activo: props.inicial?.activo ?? true
})
const errores = reactive({ name: '', usuario: '', celular: '', email: '', rol: '' })

function validar () {
  errores.name = form.name.trim() ? '' : 'Ingresa el nombre.'
  errores.usuario = editando.value || /^[a-z0-9._-]{3,30}$/.test(form.usuario.trim().toLowerCase())
    ? ''
    : 'De 3 a 30 caracteres: letras, números, punto o guion.'
  errores.celular = !form.celular || /^9\d{8}$/.test(form.celular) ? '' : '9 dígitos, empieza con 9.'
  errores.email = ''
  errores.rol = form.rol ? '' : 'Elige un rol.'
  return !Object.values(errores).some(Boolean)
}

function enviar () {
  if (!validar()) return
  emit('guardar', {
    name: form.name.trim(),
    ...(editando.value ? { activo: form.activo } : { usuario: form.usuario.trim().toLowerCase() }),
    celular: form.celular || null,
    email: form.email?.trim() || null,
    rol: form.rol
  })
}

/** Errores 422 del servidor → campos (o mensaje general). */
function errorServidor (e) {
  const data = e?.response?.data ?? {}
  Object.entries(data.errors ?? {}).forEach(([k, v]) => { if (k in errores) errores[k] = v[0] })
  if (!data.errors && data.message) errores.rol = data.message
}

defineExpose({ enviar, errorServidor })
</script>

<style lang="scss" scoped>
.usuario-form {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.usuario-form__fila {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.usuario-form__label {
  margin-top: 6px;
  font-size: 12px;
  font-weight: 700;
  color: var(--app-ink-2);
}

.usuario-form__roles {
  display: grid;
  gap: 8px;
  margin-top: 6px;
}

.usuario-form__rol {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 10px 12px;
  border: 1px solid var(--app-border-control);
  border-radius: 10px;
  background: var(--app-surface);
  color: var(--app-ink);
  text-align: left;
  font: inherit;
  cursor: pointer;

  span {
    font-size: 12px;
    color: var(--app-ink-2);
  }

  &--activo {
    border-color: var(--q-primary);
    box-shadow: 0 0 0 2px rgba($primary, 0.2);
    background: var(--app-brand-soft);
  }
}

.usuario-form__error {
  font-size: 12px;
  color: var(--app-ink-negative);
}

.usuario-form__nota {
  margin: 8px 0 0;
  font-size: 12px;
  color: var(--app-ink-2);
}
</style>
