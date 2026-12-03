import { api } from '@/boot/axios'

class CatalogoService {
  static async descargar () {
    return (await api.get('api/catalogo', { timeout: 60000 })).data
  }
}

export default CatalogoService
