import { api } from '@/boot/axios'

/** Acceso (usuario = DNI + clave generada) de coordinadores y personeros. */
class AccesoService {
  static async ver (personaId) {
    return (await api.post(`api/personas/${personaId}/acceso`)).data
  }

  static async restablecer (personaId) {
    return (await api.post(`api/personas/${personaId}/acceso/restablecer`)).data
  }
}

export default AccesoService
