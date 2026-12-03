import { defineStore } from 'pinia'
import { Cookies, LocalStorage } from 'quasar'
import { api } from '@/boot/axios'

/** Cliente del password grant sembrado por ClientTokenSeeder (backend/.env). */
export const CLIENT_ID = import.meta.env.VITE_APP_CLIENT_ID
const CLIENT_SECRET = import.meta.env.VITE_APP_SECRET

/** Refresh token: permite renovar la sesión al volver la señal sin pedir login. */
const CLAVE_REFRESH = 'regcont.refresh'
/** Copia del usuario para abrir la app sin conexión (campo). */
const CLAVE_USUARIO = 'regcont.usuario'

/**
 * Error con mensaje listo para la interfaz. Se distingue por clase y no por
 * el texto: un fallo de red o un cliente OAuth mal configurado no es un
 * AuthError y no debe mostrarse como "usuario o contraseña incorrectos".
 */
export class AuthError extends Error {
  constructor (message) {
    super(message)
    this.name = 'AuthError'
  }
}

function initialsOf (name) {
  return (name ?? '')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map(word => word[0].toUpperCase())
    .join('')
}

function guardarToken ({ access_token: access, refresh_token: refresh, expires_in: segundos }, remember) {
  Cookies.set('token', `Bearer ${access}`, {
    path: '/',
    sameSite: 'Strict',
    // En campo la app debe sobrevivir a cerrar el navegador: con "mantener la
    // sesión" la cookie dura lo mismo que el token.
    ...(remember ? { expires: `${Math.max(1, Math.floor(segundos ?? 86400))}s` } : {})
  })
  if (refresh) LocalStorage.set(CLAVE_REFRESH, refresh)
}

export const useUserStore = defineStore('user', {
  state: () => ({
    id: null,
    name: null,
    usuario: null,
    email: null,
    persona: null,
    roles: null,
    permisos: null
  }),

  getters: {
    initials: (state) => initialsOf(state.name),
    /** Usuario de campo: personero o coordinador (sin acceso global). */
    esDeCampo: (state) => !(state.permisos ?? []).some((p) => ['actas.editar', 'dashboard.ver'].includes(p))
  },

  actions: {
    /**
     * @param {{ username: string, password: string, remember?: boolean }} credentials
     */
    async login ({ username, password, remember = false }) {
      Cookies.remove('token', { path: '/' })

      let res
      try {
        res = await api.post('oauth/token', {
          grant_type: 'password',
          client_id: CLIENT_ID,
          client_secret: CLIENT_SECRET,
          username: username.trim(),
          password,
          scope: ''
        })
      } catch (error) {
        // Un solo mensaje para usuario inexistente, inactivo o contraseña
        // equivocada: el backend ya los devuelve igual (invalid_grant).
        if (error.response?.data?.error === 'invalid_grant') {
          throw new AuthError('Usuario o contraseña incorrectos.')
        }
        throw error
      }

      guardarToken(res.data, remember)

      try {
        await this.getUser()
      } catch (error) {
        Cookies.remove('token', { path: '/' })
        throw error
      }
    },

    /**
     * Renueva el access token con el refresh token. Devuelve false si no se
     * pudo (sin refresh guardado o refresh vencido/revocado).
     */
    async refrescar () {
      const refresh = LocalStorage.getItem(CLAVE_REFRESH)
      if (!refresh) return false
      try {
        const { data } = await api.post('oauth/token', {
          grant_type: 'refresh_token',
          refresh_token: refresh,
          client_id: CLIENT_ID,
          client_secret: CLIENT_SECRET,
          scope: ''
        })
        guardarToken(data, true)
        return true
      } catch (error) {
        // Solo se descarta si el servidor lo rechazó; sin red se conserva.
        if (error.response) LocalStorage.remove(CLAVE_REFRESH)
        return false
      }
    },

    async getUser () {
      try {
        const { data } = await api.get('api/user')
        this.setUser(data)
        LocalStorage.set(CLAVE_USUARIO, data)
      } catch (error) {
        // Sin conexión: se abre con el último usuario conocido.
        const guardado = !error.response && LocalStorage.getItem(CLAVE_USUARIO)
        if (!guardado) throw error
        this.setUser(guardado)
      }
    },

    /**
     * Revoca el token en el servidor y lo borra localmente. Lo local se borra
     * siempre, aunque el servidor no responda: el usuario pidió salir.
     */
    async logout () {
      try {
        await api.post('api/logout')
      } catch {
        // Sin red igual se cierra la sesión local.
      } finally {
        Cookies.remove('token', { path: '/' })
        LocalStorage.remove(CLAVE_REFRESH)
        LocalStorage.remove(CLAVE_USUARIO)
        this.clearUser()
      }
    },

    setUser (payload) {
      this.id = payload.user.id
      this.name = payload.user.name
      this.usuario = payload.user.usuario
      this.email = payload.user.email
      this.persona = payload.user.persona ?? null
      this.roles = payload.roles ?? []
      this.permisos = payload.permisos ?? []
    },

    clearUser () {
      this.$reset()
    },

    hasPermission (permission) {
      return this.permisos?.includes(permission) ?? false
    }
  }
})
