<?php

namespace App\Http\Controllers;

use App\Models\ProcesoElectoral;

abstract class Controller
{
    /** Proceso electoral activo; 409 si no hay ninguno configurado. */
    protected function procesoActivo(): ProcesoElectoral
    {
        return ProcesoElectoral::activo() ?? abort(409, 'No hay un proceso electoral activo.');
    }
}
