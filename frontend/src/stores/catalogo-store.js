import { defineStore } from 'pinia'
import CatalogoService from '@/services/CatalogoService'
import { guardar, leer } from '@/utils/db'
import { useUserStore } from './user-store'

/**
 * Catálogo de trabajo (proceso, candidatos, estados, locales y las mesas a
 * alcance del usuario). Se guarda en IndexedDB por usuario para poder abrir
 * la app y registrar actas sin señal.
 */
export const useCatalogoStore = defineStore('catalogo', {
  state: () => ({
    proceso: null,
    candidatos: [],
    estados: [],
    distritos: [],
    locales: [],
    mesas: [],
    generado_en: null,
    cargando: false,
    desdeCache: false,
    /** Dueño de lo que está en memoria: si cambia (otra sesión), se descarta. */
    usuarioId: null
  }),

  getters: {
    mesaPorNumero: (s) => Object.fromEntries(s.mesas.map((m) => [m.numero, m])),
    localesDe: (s) => (distritoId) => s.locales.filter((l) => l.distrito_id === distritoId),
    mesasDe: (s) => (localId) => s.mesas.filter((m) => m.local.id === localId),
    colorDe: (s) => (codigo) => s.candidatos.find((c) => c.codigo === codigo)?.color ?? '#64748B',
    cargado: (s) => Boolean(s.proceso)
  },

  actions: {
    clave () {
      return `catalogo:${useUserStore().id ?? 'anon'}`
    },

    /**
     * Abre primero lo guardado (instantáneo, funciona sin señal) y luego
     * intenta traer la versión del servidor.
     */
    async cargar ({ forzar = false } = {}) {
      const usuarioId = useUserStore().id
      if (this.usuarioId !== usuarioId) {
        this.$reset()
        this.usuarioId = usuarioId
      }
      if (!this.cargado) {
        const local = await leer(this.clave())
        if (local) {
          this.aplicar(local)
          this.desdeCache = true
        }
      }
      if (this.cargado && !forzar && this.desdeCache === false) return

      this.cargando = true
      try {
        const datos = await CatalogoService.descargar()
        this.aplicar(datos)
        this.desdeCache = false
        await guardar(this.clave(), datos)
      } catch (error) {
        if (!this.cargado) throw error
      } finally {
        this.cargando = false
      }
    },

    aplicar (datos) {
      this.proceso = datos.proceso
      this.candidatos = datos.candidatos
      this.estados = datos.estados
      this.distritos = datos.distritos
      this.locales = datos.locales
      this.mesas = datos.mesas
      this.generado_en = datos.generado_en
    },

    /** Refleja localmente un acta guardada en el servidor (sin re-descargar todo). */
    async actualizarActa (numero, acta) {
      const mesa = this.mesas.find((m) => m.numero === numero)
      if (!mesa) return
      mesa.acta = acta
      mesa.situacion = acta?.estado ?? 'Pendiente'
      await guardar(this.clave(), {
        proceso: this.proceso,
        candidatos: this.candidatos,
        estados: this.estados,
        distritos: this.distritos,
        locales: this.locales,
        mesas: this.mesas,
        generado_en: this.generado_en
      })
    }
  }
})
