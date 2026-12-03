import { api } from '@/boot/axios'

class AsignacionService {
  static async buscarPersona (dni) {
    return (await api.get(`api/personas/${dni}`)).data
  }

  static async coordinador (localId, persona) {
    return (await api.put(`api/locales/${localId}/coordinador`, persona)).data
  }

  static async quitarCoordinador (localId) {
    return api.delete(`api/locales/${localId}/coordinador`)
  }
}

export default AsignacionService
