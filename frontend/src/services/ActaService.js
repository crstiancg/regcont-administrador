import { api } from '@/boot/axios'

class ActaService {
  /** Registro en línea (oficina). Lanza en 4xx con { resultado, mensaje, errores }. */
  static async registrar (acta) {
    return (await api.post('api/actas', acta)).data
  }

  /** Lote de la cola offline → { resultados: [...] }. */
  static async sincronizar (actas) {
    return (await api.post('api/actas/sincronizar', { actas }, { timeout: 60000 })).data
  }
}

export default ActaService
