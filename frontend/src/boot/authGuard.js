import { defineBoot } from '#q-app'
import { Cookies, LocalStorage, Notify } from 'quasar'
import { useUserStore } from '@/stores/user-store'

/**
 * Las rutas salen de los archivos de src/pages (vue-router/auto-routes): todo
 * es privado salvo esta lista.
 */
const PUBLIC_PATHS = ['/login']

/** Sesión posible: token vigente, o refresh token para renovarlo (o para abrir sin señal). */
function haySesion () {
  return Boolean(Cookies.get('token') || LocalStorage.getItem('regcont.refresh'))
}

export async function authGuard (to) {
  const isPublic = PUBLIC_PATHS.includes(to.path)

  if (!haySesion()) {
    return isPublic ? undefined : { path: '/login', query: { redirectTo: to.fullPath } }
  }

  const userStore = useUserStore()
  if (!userStore.id) {
    try {
      await userStore.getUser()
    } catch {
      Cookies.remove('token', { path: '/' })
      return isPublic ? undefined : { path: '/login', query: { redirectTo: to.fullPath } }
    }
  }

  if (to.path === '/login') return { path: '/' }

  // Personeros y coordinadores trabajan en la vista de campo.
  if (to.path === '/' && userStore.esDeCampo) return { path: '/campo' }

  // Cada página declara el permiso que exige con definePage({ meta: { permiso } }).
  // Esconder la pantalla es comodidad; la autorización real la hace la API.
  const permiso = to.meta?.permiso
  if (permiso && !userStore.hasPermission(permiso)) {
    Notify.create({
      type: 'negative',
      message: 'No tiene permiso para acceder a este módulo.',
      position: 'top-right',
      timeout: 3000
    })
    return { path: userStore.esDeCampo ? '/campo' : '/' }
  }
}

export default defineBoot(({ router }) => {
  router.beforeEach(authGuard)
})
