<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /** Permisos del sistema (guard api). */
    public const PERMISOS = [
        'dashboard.ver' => 'Ver dashboard y resultados',
        'actas.ver' => 'Ver actas',
        'actas.registrar' => 'Registrar actas (de su mesa/local si es personero o coordinador)',
        'actas.editar' => 'Corregir cualquier acta',
        'mesas.gestionar' => 'Gestionar catálogo de mesas',
        'locales.gestionar' => 'Gestionar locales de votación',
        'personas.gestionar' => 'Gestionar personas',
        'coordinadores.gestionar' => 'Asignar coordinadores de local',
        'personeros.gestionar' => 'Asignar personeros de mesa',
        'procesos.gestionar' => 'Gestionar procesos, candidatos y datos ONPE',
        'importar' => 'Importar datos desde Excel',
        'usuarios.gestionar' => 'Gestionar usuarios y roles',
    ];

    public const ROLES = [
        'administrador' => '*',
        'supervisor' => ['dashboard.ver', 'actas.ver'],
        'digitador' => [
            'dashboard.ver', 'actas.ver', 'actas.registrar', 'actas.editar',
            'personas.gestionar', 'coordinadores.gestionar', 'personeros.gestionar',
        ],
        'coordinador' => ['actas.ver', 'actas.registrar'],
        'personero' => ['actas.registrar'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::PERMISOS) as $nombre) {
            Permission::findOrCreate($nombre, 'api');
        }

        foreach (self::ROLES as $rol => $permisos) {
            Role::findOrCreate($rol, 'api')
                ->syncPermissions($permisos === '*' ? array_keys(self::PERMISOS) : $permisos);
        }
    }
}
