const entero = new Intl.NumberFormat('es-PE', { maximumFractionDigits: 0 })
const decimal = new Intl.NumberFormat('es-PE', { minimumFractionDigits: 1, maximumFractionDigits: 1 })

/** 12345 → "12,345" */
export const num = (v) => entero.format(Number(v ?? 0))

/** 48.234 → "48.2 %" */
export const pct = (v) => `${decimal.format(Number(v ?? 0))} %`

/** ISO → "06/12 18:30" */
export function fechaHora (iso) {
  if (!iso) return '—'
  return new Intl.DateTimeFormat('es-PE', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }).format(new Date(iso))
}

/** Hace cuánto (para "actualizado hace 12 s"). */
export function haceCuanto (iso, ahora = Date.now()) {
  if (!iso) return ''
  const s = Math.max(0, Math.round((ahora - new Date(iso).getTime()) / 1000))
  if (s < 60) return `hace ${s} s`
  if (s < 3600) return `hace ${Math.floor(s / 60)} min`
  return `hace ${Math.floor(s / 3600)} h`
}

/** Color de estado de acta → status de AppChip. */
export function estadoChip (situacion) {
  return {
    Normal: 'positive',
    'Con votos impugnados': 'info',
    Observada: 'warning',
    Anulada: 'negative'
  }[situacion] ?? 'warning'
}
