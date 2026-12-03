import { api } from '@/boot/axios'

class MesaService {
  /** Paginado del servidor → { data, total } (mismo contrato que AppTable). */
  static async getData (params) {
    const { data } = await api.get('api/mesas', { params })
    return { data: data.data, total: data.meta?.total ?? data.data.length }
  }

  static async get (numero) {
    return (await api.get(`api/mesas/${numero}`)).data.data
  }

  static async asignarPersonero (mesaId, persona) {
    return (await api.put(`api/mesas/${mesaId}/personero`, persona)).data
  }
}

export default MesaService
