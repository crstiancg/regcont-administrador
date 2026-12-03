<template>
  <q-layout view="hHh lpR fFf">
    <q-header class="campo__header">
      <div class="campo__top">
        <div class="campo__quien">
          <div class="campo__nombre">{{ userStore.name }}</div>
          <div class="campo__rol">{{ userStore.roles?.[0] }} · {{ catalogo.proceso?.ambito }}</div>
        </div>
        <SwitchDarkMode />
        <q-btn
          flat
          round
          dense
          icon="logout"
          aria-label="Cerrar sesión"
          @click="salir"
        />
      </div>

      <!-- Estado siempre visible: red + cola. Es lo primero que el personero necesita saber. -->
      <div :class="['campo__estado', enLinea ? 'campo__estado--on' : 'campo__estado--off']">
        <q-icon
          :name="enLinea ? 'wifi' : 'wifi_off'"
          size="18px"
        />
        <span v-if="enLinea && !cola.pendientes.length">En línea · todo enviado</span>
        <span v-else-if="enLinea">En línea · {{ cola.pendientes.length }} por enviar</span>
        <span v-else>Sin conexión · {{ cola.pendientes.length }} guardada(s) en el celular</span>
        <q-space />
        <q-btn
          v-if="cola.pendientes.length"
          dense
          unelevated
          size="sm"
          color="white"
          text-color="dark"
          label="Enviar ahora"
          :loading="cola.sincronizando"
          :disable="!enLinea"
          @click="cola.sincronizar()"
        />
      </div>
    </q-header>

    <q-page-container>
      <q-page class="campo">
        <div
          v-if="catalogo.cargando && !catalogo.cargado"
          class="campo__vacio"
        >
          <q-spinner-dots
            size="36px"
            color="primary"
          />
          Descargando sus mesas…
        </div>

        <div
          v-else-if="!catalogo.mesas.length"
          class="campo__vacio"
        >
          <q-icon
            name="info"
            size="36px"
          />
          No tiene mesas asignadas. Comuníquese con la oficina de personeros.
        </div>

        <template v-else>
          <!-- Rechazadas: necesitan atención -->
          <section
            v-if="cola.rechazadas.length"
            class="campo__seccion"
          >
            <h2 class="campo__h2 campo__h2--alerta">
              Requieren corrección ({{ cola.rechazadas.length }})
            </h2>
            <div
              v-for="r in cola.rechazadas"
              :key="r.uuid"
              class="campo__rechazada"
            >
              <div class="campo__rechazadaTop">
                <b>Mesa {{ r.mesa }}</b>
                <div>
                  <q-btn
                    flat
                    dense
                    size="sm"
                    label="Corregir"
                    @click="abrir(catalogo.mesaPorNumero[r.mesa])"
                  />
                  <q-btn
                    flat
                    dense
                    size="sm"
                    color="negative"
                    label="Descartar"
                    @click="descartar(r)"
                  />
                </div>
              </div>
              <div class="campo__rechazadaMsg">{{ r.mensaje }}</div>
            </div>
          </section>

          <section class="campo__seccion">
            <div class="campo__h2Fila">
              <h2 class="campo__h2">
                Mis mesas ({{ hechas }}/{{ catalogo.mesas.length }})
              </h2>
              <q-btn
                flat
                dense
                size="sm"
                icon="sync"
                label="Actualizar"
                :loading="catalogo.cargando"
                :disable="!enLinea"
                @click="catalogo.cargar({ forzar: true })"
              />
            </div>

            <q-input
              v-if="catalogo.mesas.length > 6"
              v-model="filtro"
              dense
              outlined
              inputmode="numeric"
              placeholder="Buscar N° de mesa"
              class="q-mb-sm"
            >
              <template #prepend>
                <q-icon name="search" />
              </template>
            </q-input>

            <button
              v-for="m in mesasFiltradas"
              :key="m.id"
              type="button"
              class="campo__mesa"
              @click="abrir(m)"
            >
              <div class="campo__mesaIzq">
                <div class="campo__mesaNum">Mesa {{ m.numero }}</div>
                <div class="campo__mesaLocal">{{ m.local.nombre }}</div>
              </div>
              <AppChip
                :status="situacion(m).chip"
                :label="situacion(m).texto"
              />
              <q-icon
                name="chevron_right"
                size="22px"
                class="campo__mesaFlecha"
              />
            </button>
          </section>

          <p class="campo__pie">
            Catálogo {{ catalogo.desdeCache ? 'guardado en el celular' : 'actualizado' }} · {{ fechaHora(catalogo.generado_en) }}
          </p>
        </template>
      </q-page>
    </q-page-container>

    <q-dialog
      v-model="dialogo"
      maximized
      transition-show="slide-up"
      transition-hide="slide-down"
    >
      <q-card
        v-if="mesaSel"
        class="campo__acta"
      >
        <div class="campo__actaHead">
          <q-btn
            flat
            round
            dense
            icon="arrow_back"
            aria-label="Volver"
            @click="dialogo = false"
          />
          <div>
            <div class="campo__actaTitulo">Mesa {{ mesaSel.numero }}</div>
            <div class="campo__actaSub">{{ mesaSel.local.nombre }} · {{ mesaSel.local.distrito }}</div>
          </div>
        </div>
        <div class="campo__actaBody">
          <ActaFormulario
            ref="formRef"
            :mesa="mesaSel"
            :en-cola="cola.porMesa[mesaSel.numero] ?? null"
            :candidatos="catalogo.candidatos"
            :estados="catalogo.estados"
            :guardando="guardando"
            modo="campo"
            @guardar="guardar"
          />
        </div>
      </q-card>
    </q-dialog>
  </q-layout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { Dialog, Notify } from 'quasar'
import { useRouter } from 'vue-router'
import AppChip from '@/components/AppChip.vue'
import SwitchDarkMode from '@/components/SwitchDarkMode.vue'
import { useConexion } from '@/composables/useConexion'
import ActaFormulario from '@/modules/Actas/ActaFormulario.vue'
import { useCatalogoStore } from '@/stores/catalogo-store'
import { useColaStore } from '@/stores/cola-store'
import { useUserStore } from '@/stores/user-store'
import { estadoChip, fechaHora } from '@/utils/formato'

const router = useRouter()
const userStore = useUserStore()
const catalogo = useCatalogoStore()
const cola = useColaStore()
const { enLinea } = useConexion()

const filtro = ref('')
const dialogo = ref(false)
const mesaSel = ref(null)
const guardando = ref(false)
const formRef = ref()

onMounted(async () => {
  cola.iniciarAutoSync()
  try {
    await catalogo.cargar()
  } catch {
    Notify.create({ type: 'warning', message: 'No se pudieron descargar sus mesas. Conéctese a internet al menos una vez.' })
  }
})

const mesasFiltradas = computed(() => {
  const f = filtro.value.replace(/\D/g, '')
  return f ? catalogo.mesas.filter((m) => m.numero.includes(f)) : catalogo.mesas
})

function situacion (m) {
  const enCola = cola.porMesa[m.numero]
  if (enCola?.estado === 'rechazada') return { chip: 'negative', texto: 'Corregir' }
  if (enCola) return { chip: 'warning', texto: 'Por enviar' }
  if (m.acta) return { chip: estadoChip(m.acta.estado), texto: `Enviada · ${m.acta.estado}` }
  return { chip: 'info', texto: 'Pendiente' }
}

const hechas = computed(() => catalogo.mesas.filter((m) => m.acta || cola.porMesa[m.numero]).length)

function abrir (m) {
  if (!m) return
  mesaSel.value = m
  dialogo.value = true
}

async function guardar (acta) {
  guardando.value = true
  try {
    const r = await cola.registrar({ ...acta, origen: 'campo' })
    if (['ok', 'sin_cambios', 'encolada'].includes(r.resultado)) {
      Notify.create({
        type: r.resultado === 'encolada' ? 'warning' : 'positive',
        icon: r.resultado === 'encolada' ? 'schedule_send' : 'check_circle',
        message: r.mensaje,
        position: 'top',
        timeout: 2500
      })
      dialogo.value = false
    } else {
      formRef.value?.mostrarError(r.mensaje)
    }
  } catch {
    formRef.value?.mostrarError('No se pudo guardar. Intente de nuevo.')
  } finally {
    guardando.value = false
  }
}

function descartar (r) {
  Dialog.create({
    title: `Descartar mesa ${r.mesa}`,
    message: 'Se borrará del celular el acta rechazada. No afecta lo registrado en el servidor.',
    cancel: { flat: true, label: 'Cancelar' },
    ok: { color: 'negative', label: 'Descartar' }
  }).onOk(() => cola.descartar(r.uuid))
}

function salir () {
  const aviso = cola.items.length
    ? `Tiene ${cola.items.length} acta(s) sin enviar en este celular. Si cierra sesión NO se borran, pero no se enviarán hasta que vuelva a ingresar.`
    : '¿Cerrar sesión?'
  Dialog.create({ title: 'Cerrar sesión', message: aviso, cancel: { flat: true, label: 'Cancelar' }, ok: { label: 'Cerrar sesión' } })
    .onOk(async () => {
      await userStore.logout()
      router.replace('/login')
    })
}
</script>

<style lang="scss" scoped>
.campo__header {
  background: var(--app-surface);
  color: var(--app-ink);
  border-bottom: 1px solid var(--app-border-subtle);
}

.campo__top {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 10px 12px 8px 16px;
}

.campo__quien {
  flex: 1;
  min-width: 0;
}

.campo__nombre {
  font-size: 15px;
  font-weight: 700;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.campo__rol {
  font-size: 12px;
  color: var(--app-ink-2);
  text-transform: capitalize;
}

.campo__estado {
  display: flex;
  align-items: center;
  gap: 8px;
  min-height: 40px;
  padding: 6px 12px 6px 16px;
  color: #fff;
  font-size: 13px;
  font-weight: 600;

  &--on {
    background: #15803d;
  }

  &--off {
    background: #b45309;
  }
}

.campo {
  padding: 14px 14px 40px;
  max-width: 640px;
  margin: 0 auto;
}

.campo__seccion {
  margin-bottom: 18px;
}

.campo__h2Fila {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.campo__h2 {
  margin: 4px 0 10px;
  font-size: 15px;
  font-weight: 800;
  line-height: 1.3;
  color: var(--app-ink);

  &--alerta {
    color: var(--app-ink-negative);
  }
}

.campo__mesa {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  min-height: 68px;
  margin-bottom: 8px;
  padding: 12px 10px 12px 16px;
  border: 1px solid var(--app-border-subtle);
  border-radius: 14px;
  background: var(--app-surface);
  color: var(--app-ink);
  font: inherit;
  text-align: left;
  cursor: pointer;

  &:active {
    transform: scale(0.99);
  }
}

.campo__mesaIzq {
  flex: 1;
  min-width: 0;
}

.campo__mesaNum {
  font-family: $font-mono;
  font-size: 17px;
  font-weight: 700;
}

.campo__mesaLocal {
  font-size: 12px;
  color: var(--app-ink-2);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.campo__mesaFlecha {
  color: var(--app-ink-2);
}

.campo__rechazada {
  margin-bottom: 8px;
  padding: 10px 12px;
  border: 1px solid var(--app-negative-border);
  border-radius: 12px;
  background: var(--app-negative-soft);
}

.campo__rechazadaTop {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.campo__rechazadaMsg {
  font-size: 12.5px;
  color: var(--app-ink-negative);
}

.campo__vacio {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  padding: 60px 20px;
  text-align: center;
  color: var(--app-ink-2);
}

.campo__pie {
  margin-top: 16px;
  text-align: center;
  font-size: 11.5px;
  color: var(--app-ink-2);
}

.campo__acta {
  background: var(--app-page);
}

.campo__actaHead {
  position: sticky;
  top: 0;
  z-index: 1;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  background: var(--app-surface);
  border-bottom: 1px solid var(--app-border-subtle);
}

.campo__actaTitulo {
  font-family: $font-mono;
  font-size: 18px;
  font-weight: 700;
  color: var(--app-ink);
}

.campo__actaSub {
  font-size: 12px;
  color: var(--app-ink-2);
}

.campo__actaBody {
  max-width: 640px;
  margin: 0 auto;
  padding: 16px 14px 32px;
}
</style>
