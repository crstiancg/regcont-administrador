/** '#E3191F' + 0.4 → 'rgba(227,25,31,0.4)' */
export function conAlfa (hex, alfa) {
  const h = (hex ?? '#64748B').replace('#', '')
  const n = parseInt(h.length === 3 ? h.split('').map((c) => c + c).join('') : h.slice(0, 6), 16)
  return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${alfa})`
}

export const GRIS = '#94A3B8'
