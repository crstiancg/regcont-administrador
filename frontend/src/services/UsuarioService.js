import { api } from '@/boot/axios'

/** Usuarios del sistema (oficina se crea aquí; campo nace en las asignaciones). */
class UsuarioService {
  /** Paginado del servidor → { data, total } (mismo contrato que AppTable). */
  static async getData (params) {
    return (await api.get('api/usuarios', { params })).data
  }

  /** → { usuario, acceso } */
  static async crear (datos) {
    return (await api.post('api/usuarios', datos)).data
  }

  static async actualizar (id, datos) {
    return (await api.put(`api/usuarios/${id}`, datos)).data
  }

  static async acceso (id) {
    return (await api.post(`api/usuarios/${id}/acceso`)).data
  }

  static async restablecer (id) {
    return (await api.post(`api/usuarios/${id}/restablecer`)).data
  }
}

export default UsuarioService
