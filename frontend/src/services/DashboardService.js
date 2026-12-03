import { api } from '@/boot/axios'

class DashboardService {
  /** @param {{ distrito_id?: number|null }} params */
  static async resumen (params = {}) {
    return (await api.get('api/dashboard', { params })).data
  }
}

export default DashboardService
