/** Roles que se asignan desde Usuarios (los de campo salen de las asignaciones). */
export const ROLES_OFICINA = [
  { value: 'administrador', label: 'Administrador', descripcion: 'Todo, incluido crear usuarios.' },
  { value: 'digitador', label: 'Digitador', descripcion: 'Digita y corrige actas; asigna coordinadores y personeros.' },
  { value: 'supervisor', label: 'Supervisor', descripcion: 'Solo mira el dashboard y las actas.' }
]

export const ETIQUETA_ROL = {
  administrador: 'Administrador',
  digitador: 'Digitador',
  supervisor: 'Supervisor',
  coordinador: 'Coordinador',
  personero: 'Personero'
}
