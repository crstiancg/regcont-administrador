<template>
  <AppDialog
    v-model="abierto"
    title="Acceso al sistema"
  >
    <div
      v-if="cargando"
      class="acceso__cargando"
    >
      <q-spinner-dots
        size="32px"
        color="primary"
      />
    </div>

    <template v-else-if="acceso">
      <div class="acceso__quien">
        <div class="acceso__nombre">{{ acceso.nombre }}</div>
        <div class="acceso__cargos">
          <span
            v-for="c in cargos"
            :key="c"
          >{{ c }}</span>
        </div>
      </div>

      <div class="acceso__credenciales">
        <div class="acceso__dato">
          <span class="acceso__label">Usuario</span>
          <b class="acceso__valor">{{ acceso.usuario }}</b>
        </div>
        <div class="acceso__dato">
          <span class="acceso__label">Clave</span>
          <b
            v-if="acceso.clave"
            class="acceso__valor"
          >{{ acceso.clave }}</b>
          <span
            v-else
            class="acceso__sinClave"
          >La persona ya cambió su clave. Genera una nueva para reenviarla.</span>
        </div>
      </div>

      <p
        v-if="!acceso.activo"
        class="acceso__aviso"
      >
        <q-icon
          name="block"
          size="16px"
        />
        {{ acceso.persona ? 'Cuenta desactivada: ya no tiene local ni mesa a cargo.' : 'Cuenta desactivada.' }}
      </p>

      <div class="acceso__acciones">
        <AppButton
          variant="primary"
          icon="mdi-whatsapp"
          :label="acceso.celular ? `Enviar a ${acceso.celular}` : 'Enviar por WhatsApp'"
          :disable="!acceso.clave || !acceso.activo"
          @click="enviarWhatsapp"
        />
        <AppButton
          icon="content_copy"
          label="Copiar mensaje"
          :disable="!acceso.clave"
          @click="copiar"
        />
        <AppButton
          variant="tertiary"
          icon="lock_reset"
          label="Generar nueva clave"
          :loading="restableciendo"
          @click="restablecer"
        />
      </div>
      <p
        v-if="!acceso.celular"
        class="acceso__nota"
      >
        No tiene celular registrado: WhatsApp te pedirá elegir el contacto.
      </p>
    </template>
  </AppDialog>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { copyToClipboard, Dialog, Notify } from 'quasar'
import AppButton from '@/components/AppButton.vue'
import AppDialog from '@/components/AppDialog.vue'
import AccesoService from '@/services/AccesoService'
import UsuarioService from '@/services/UsuarioService'
import { ETIQUETA_ROL } from '@/modules/Usuarios/roles'

const abierto = defineModel({ type: Boolean, default: false })
const props = defineProps({
  /** Persona cuyo acceso se muestra. */
  personaId: { type: Number, default: null },
  /** Usuario de oficina (sin persona): se consulta por su id. */
  usuarioId: { type: Number, default: null },
  /** Acceso ya conocido (p. ej. recién asignado): evita pedirlo de nuevo. */
  inicial: { type: Object, default: null }
})

const acceso = ref(null)
const cargando = ref(false)
const restableciendo = ref(false)

watch(abierto, async (v) => {
  if (!v) return
  if (props.inicial) {
    acceso.value = props.inicial
    return
  }
  acceso.value = null
  cargando.value = true
  try {
    acceso.value = props.personaId
      ? await AccesoService.ver(props.personaId)
      : await UsuarioService.acceso(props.usuarioId)
  } catch (e) {
    Notify.create({ type: 'negative', message: e.response?.data?.message ?? 'No se pudo obtener el acceso.' })
    abierto.value = false
  } finally {
    cargando.value = false
  }
})

const cargos = computed(() => {
  const a = acceso.value?.asignaciones ?? {}
  return [
    ...(a.coordinador ?? []).map((l) => `Coordinador del local ${l}`),
    ...((a.personero ?? []).length ? [`Personero de la mesa ${a.personero.join(', ')}`] : [])
  ]
})

// En producción, VITE_APP_URL_PUBLICA es la dirección que abren los personeros.
// Campo entra directo a /campo; la oficina, al inicio.
const urlIngreso = () => `${(import.meta.env.VITE_APP_URL_PUBLICA || window.location.origin).replace(/\/$/, '')}${acceso.value?.persona ? '/campo' : '/'}`

const mensaje = computed(() => {
  const a = acceso.value
  if (!a) return ''
  return [
    `Hola ${a.persona?.nombres ?? a.nombre ?? ''}, te saluda la oficina de personeros.`,
    'Este es tu acceso a RegCont · Segunda Elección Regional 2026 · Puno.',
    '',
    `Ingresa en: ${urlIngreso()}`,
    `Usuario: ${a.usuario}`,
    `Clave: ${a.clave}`,
    '',
    ...(cargos.value.length
      ? ['Estás a cargo de:', ...cargos.value.map((c) => `• ${c}`), '']
      : [`Rol: ${(a.roles ?? []).map((r) => ETIQUETA_ROL[r] ?? r).join(', ')}`, '']),
    ...(a.persona
      ? ['Importante: entra una vez con señal ANTES del día de la elección. Después funciona aunque no haya internet: guarda tus actas y las envía sola cuando vuelve la señal.']
      : []),
    'No compartas tu clave.'
  ].join('\n')
})

function enviarWhatsapp () {
  const cel = acceso.value.celular
  const destino = cel ? `51${cel}` : ''
  window.open(`https://wa.me/${destino}?text=${encodeURIComponent(mensaje.value)}`, '_blank', 'noopener')
}

async function copiar () {
  await copyToClipboard(mensaje.value)
  Notify.create({ type: 'positive', message: 'Mensaje copiado.', timeout: 1500 })
}

function restablecer () {
  Dialog.create({
    title: 'Generar nueva clave',
    message: 'La clave anterior dejará de funcionar y se cerrará su sesión en el celular. Lo que tenga guardado sin enviar no se pierde: se envía al volver a ingresar.',
    cancel: { flat: true, label: 'Cancelar' },
    ok: { color: 'primary', label: 'Generar' }
  }).onOk(async () => {
    restableciendo.value = true
    try {
      acceso.value = acceso.value.persona
        ? await AccesoService.restablecer(acceso.value.persona.id)
        : await UsuarioService.restablecer(acceso.value.id)
      Notify.create({ type: 'positive', message: 'Clave nueva generada. Envíasela.' })
    } catch (e) {
      Notify.create({ type: 'negative', message: e.response?.data?.message ?? 'No se pudo generar la clave.' })
    } finally {
      restableciendo.value = false
    }
  })
}
</script>

<style lang="scss" scoped>
.acceso__cargando {
  display: flex;
  justify-content: center;
  padding: 32px 0;
}

.acceso__nombre {
  font-size: 16px;
  font-weight: 700;
  color: var(--app-ink);
}

.acceso__cargos {
  display: flex;
  flex-direction: column;
  margin-top: 2px;
  font-size: 12.5px;
  color: var(--app-ink-2);
}

.acceso__credenciales {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  margin: 16px 0;
}

.acceso__dato {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 12px 14px;
  border: 1px solid var(--app-border-subtle);
  border-radius: 10px;
  background: var(--app-page);
}

.acceso__label {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.5px;
  text-transform: uppercase;
  color: var(--app-ink-2);
}

.acceso__valor {
  font-family: $font-mono;
  font-size: 20px;
  overflow-wrap: anywhere;
  letter-spacing: 1px;
  color: var(--app-ink);
}

.acceso__sinClave {
  font-size: 12.5px;
  color: var(--app-ink-warning);
}

.acceso__aviso {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0 0 12px;
  font-size: 12.5px;
  font-weight: 600;
  color: var(--app-ink-negative);
}

.acceso__acciones {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.acceso__nota {
  margin: 10px 0 0;
  font-size: 12px;
  color: var(--app-ink-2);
}
</style>
