import { defineBoot } from '#q-app'
import axios from 'axios'
import { Cookies, Notify } from 'quasar'

const api = axios.create({
  baseURL: import.meta.env.VITE_APP_API_URL,
  timeout: 30000,
  headers: { Accept: 'application/json' }
})

api.interceptors.request.use((config) => {
  const token = Cookies.get('token')
  if (token) config.headers.Authorization = token
  return config
})

/** Una sola renovación en curso aunque fallen varias peticiones a la vez. */
let renovando = null

export default defineBoot(({ app, router, store }) => {
  api.interceptors.response.use(
    (response) => response,
    async (error) => {
      const status = error.response?.status
      const config = error.config ?? {}
      // Un 401 de /oauth/token es un cliente mal configurado o un refresh
      // vencido, no una sesión que renovar: ahí lo maneja quien llamó.
      const esToken = config.url?.includes('oauth/token')

      if (status === 401 && !esToken) {
        if (!config._reintento) {
          const { useUserStore } = await import('@/stores/user-store')
          renovando ??= useUserStore(store).refrescar().finally(() => { renovando = null })
          if (await renovando) {
            config._reintento = true
            config.headers.Authorization = Cookies.get('token')
            return api(config)
          }
        }
        Cookies.remove('token', { path: '/' })
        router.replace({ path: '/login', query: { redirectTo: router.currentRoute.value.fullPath } })
      } else if (status === 403) {
        Notify.create({
          type: 'negative',
          message: error.response?.data?.message || 'No tiene permisos para realizar esta acción.',
          position: 'top-right',
          timeout: 3000
        })
      }

      return Promise.reject(error)
    }
  )

  app.config.globalProperties.$axios = axios
  app.config.globalProperties.$api = api
})

export { api }
