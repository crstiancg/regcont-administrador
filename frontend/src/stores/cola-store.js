import { defineStore } from 'pinia'
import ActaService from '@/services/ActaService'
import { db } from '@/utils/db'
import { enLinea } from '@/composables/useConexion'
import { useCatalogoStore } from './catalogo-store'
import { useUserStore } from './user-store'

const LOTE = 50
const INTERVALO_MS = 30000

/** Resultados del servidor que sacan el acta de la cola. */
const ACEPTADAS = ['ok', 'sin_cambios']

function nuevoUuid () {
  return crypto.randomUUID?.() ?? 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0
    return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16)
  })
}

const esErrorDeRed = (error) => Boolean(error?.isAxiosError) && !error.response

/**
 * Cola de actas capturadas (IndexedDB). Cada acta lleva un UUID generado en
 * el dispositivo: reenviarla no la duplica en el servidor.
 * Estados: pendiente → (enviada y se borra) | rechazada (el servidor la
 * devolvió con un motivo: hay que corregirla).
 */
export const useColaStore = defineStore('cola', {
  state: () => ({
    items: [],
    sincronizando: false,
    ultimoEnvio: null,
    ultimoError: null
  }),

  getters: {
    pendientes: (s) => s.items.filter((i) => i.estado === 'pendiente'),
    rechazadas: (s) => s.items.filter((i) => i.estado === 'rechazada'),
    porMesa: (s) => Object.fromEntries(s.items.map((i) => [i.mesa, i]))
  },

  actions: {
    /**
     * Solo las actas de quien tiene la sesión: en un celular compartido, lo
     * que capturó otra persona se envía cuando ella vuelva a ingresar.
     */
    async cargar () {
      const usuarioId = useUserStore().id
      this.items = (await db.cola.orderBy('creado_en').toArray())
        .filter((i) => !i.usuario_id || i.usuario_id === usuarioId)
    },

    /**
     * Registra un acta: si hay señal la envía al momento; si no (o se corta),
     * queda en la cola. Devuelve { resultado, mensaje, encolada }.
     * @param {object} acta datos del formulario (sin uuid)
     */
    async registrar (acta) {
      const existente = this.porMesa[acta.mesa]
      const item = {
        ...acta,
        uuid: acta.uuid ?? existente?.uuid ?? nuevoUuid(),
        usuario_id: useUserStore().id,
        capturado_en: new Date().toISOString(),
        creado_en: existente?.creado_en ?? Date.now(),
        estado: 'pendiente',
        mensaje: null
      }

      await db.cola.put(item)
      await this.cargar()

      if (!enLinea.value) {
        return { resultado: 'encolada', mensaje: 'Guardada en el celular. Se enviará al recuperar la señal.', encolada: true }
      }

      // Solo la llamada va en el try: un fallo local después (IndexedDB) no
      // debe confundirse con falta de señal.
      let respuesta
      try {
        respuesta = await ActaService.registrar(this.payload(item))
      } catch (error) {
        if (esErrorDeRed(error)) {
          return { resultado: 'encolada', mensaje: 'Sin respuesta del servidor. Quedó guardada y se reintentará.', encolada: true }
        }
        respuesta = { ...(error.response.data ?? {}), uuid: item.uuid }
        if (!respuesta.resultado) throw error
      }
      await this.procesar([respuesta])
      return { ...respuesta, encolada: false }
    },

    /**
     * Item de la cola → cuerpo para la API. En la cola `estado` es el de la
     * cola (pendiente/rechazada); el del acta viaja como `estado_acta`.
     */
    payload (item) {
      const { estado: _cola, mensaje: _msg, creado_en: _creado, usuario_id: _usuario, estado_acta: estadoActa, ...acta } = item
      return { ...acta, estado: estadoActa, origen: acta.origen ?? 'campo' }
    },

    /** Envía todo lo pendiente en lotes. */
    async sincronizar () {
      if (this.sincronizando || !enLinea.value || !useUserStore().id) return
      await this.cargar()
      if (!this.pendientes.length) return

      this.sincronizando = true
      this.ultimoError = null
      try {
        for (let i = 0; i < this.pendientes.length; i += LOTE) {
          const lote = this.pendientes.slice(i, i + LOTE).map((item) => this.payload(item))
          const { resultados } = await ActaService.sincronizar(lote)
          await this.procesar(resultados)
        }
        this.ultimoEnvio = new Date().toISOString()
      } catch (error) {
        this.ultimoError = esErrorDeRed(error) ? 'Sin conexión con el servidor.' : (error.response?.data?.message ?? 'Error al sincronizar.')
      } finally {
        this.sincronizando = false
        await this.cargar()
      }
    },

    async procesar (resultados) {
      const catalogo = useCatalogoStore()
      for (const r of resultados) {
        if (ACEPTADAS.includes(r.resultado)) {
          await db.cola.delete(r.uuid)
          if (r.acta) await catalogo.actualizarActa(r.mesa, r.acta)
        } else {
          await db.cola.update(r.uuid, { estado: 'rechazada', mensaje: r.mensaje })
        }
      }
      await this.cargar()
    },

    async descartar (uuid) {
      await db.cola.delete(uuid)
      await this.cargar()
    },

    /** Reintento automático: cada 30 s y apenas vuelve la señal. Idempotente. */
    iniciarAutoSync () {
      // Siempre recargar: puede ser otra sesión en el mismo celular.
      this.cargar()
      if (this._timer) return
      this._timer = setInterval(() => this.sincronizar(), INTERVALO_MS)
      window.addEventListener('online', () => this.sincronizar())
      this.sincronizar()
    }
  }
})
