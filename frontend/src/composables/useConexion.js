import { onBeforeUnmount, onMounted, ref } from 'vue'

/** Estado de red compartido por toda la app (un solo par de listeners). */
const enLinea = ref(typeof navigator === 'undefined' ? true : navigator.onLine)
let suscriptores = 0
const actualizar = () => { enLinea.value = navigator.onLine }

export function useConexion () {
  onMounted(() => {
    if (suscriptores++ === 0) {
      window.addEventListener('online', actualizar)
      window.addEventListener('offline', actualizar)
    }
    actualizar()
  })
  onBeforeUnmount(() => {
    if (--suscriptores === 0) {
      window.removeEventListener('online', actualizar)
      window.removeEventListener('offline', actualizar)
    }
  })
  return { enLinea }
}

export { enLinea }
