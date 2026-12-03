import Dexie from 'dexie'

/**
 * Base local (IndexedDB) para trabajar sin conexión.
 * - kv:   valores sueltos (catálogo descargado, última sincronización).
 * - cola: actas capturadas pendientes de enviar. La clave es el UUID que
 *         también usa el servidor, así un reenvío nunca duplica.
 */
export const db = new Dexie('regcont')

db.version(1).stores({
  kv: '&clave',
  cola: '&uuid, mesa, estado, creado_en'
})

export async function leer (clave) {
  return (await db.kv.get(clave))?.valor ?? null
}

/** Guarda una copia plana: IndexedDB no acepta los proxies reactivos de Vue/Pinia. */
export async function guardar (clave, valor) {
  await db.kv.put({ clave, valor: JSON.parse(JSON.stringify(valor)) })
}
