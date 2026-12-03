<?php

namespace App\Services;

use App\Models\Acta;
use App\Models\ActaHistorial;
use App\Models\EstadoActa;
use App\Models\Mesa;
use App\Models\ProcesoElectoral;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Registro de actas (oficina y campo). Un acta por mesa: se crea o se
 * actualiza según el N° de mesa, y el UUID generado en el dispositivo hace
 * que reenviar el mismo registro (cola offline) no duplique nada.
 */
class ActaService
{
    public const OK = 'ok';

    public const SIN_CAMBIOS = 'sin_cambios';

    public const CONFLICTO = 'conflicto';

    public const INVALIDO = 'invalido';

    public const NO_AUTORIZADO = 'no_autorizado';

    public function __construct(private AlcanceUsuario $alcance) {}

    /**
     * @param  array{uuid?: string, mesa: string, estado: string, votos: array<string, int>, votos_blancos: int, votos_nulos: int, votos_impugnados?: int, electores_habiles?: int|null, observaciones?: string|null, capturado_en?: string|null}  $datos
     * @return array{uuid: string|null, mesa: string|null, resultado: string, mensaje: string, errores?: array<string, list<string>>, acta?: Acta}
     */
    public function registrar(array $datos, User $user, string $origen, ProcesoElectoral $proceso): array
    {
        $uuid = $datos['uuid'] ?? null;
        $numero = isset($datos['mesa']) ? str_pad((string) $datos['mesa'], 6, '0', STR_PAD_LEFT) : null;
        $respuesta = fn (string $resultado, string $mensaje, array $extra = []) => ['uuid' => $uuid, 'mesa' => $numero, 'resultado' => $resultado, 'mensaje' => $mensaje, ...$extra];

        $candidatos = $proceso->candidatos()->pluck('id', 'codigo');
        $estados = EstadoActa::query()->get()->keyBy('nombre');

        $validator = Validator::make($datos, [
            'uuid' => ['nullable', 'uuid'],
            'mesa' => ['required', 'digits_between:1,6'],
            'estado' => ['required', 'string', 'in:'.$estados->keys()->implode(',')],
            'votos' => ['required', 'array:'.$candidatos->keys()->implode(',')],
            ...$candidatos->keys()->mapWithKeys(fn ($c) => ["votos.$c" => ['required', 'integer', 'min:0', 'max:1000']])->all(),
            'votos_blancos' => ['required', 'integer', 'min:0', 'max:1000'],
            'votos_nulos' => ['required', 'integer', 'min:0', 'max:1000'],
            'votos_impugnados' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'electores_habiles' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'capturado_en' => ['nullable', 'date'],
        ], [], [
            'votos_blancos' => 'votos en blanco',
            'votos_nulos' => 'votos nulos',
            'votos_impugnados' => 'votos impugnados',
            'electores_habiles' => 'electores hábiles',
        ]);

        if ($validator->fails()) {
            return $respuesta(self::INVALIDO, $validator->errors()->first(), ['errores' => $validator->errors()->toArray()]);
        }

        $mesa = Mesa::query()->with('proceso')->where('proceso_electoral_id', $proceso->id)->where('numero', $numero)->first();
        if (! $mesa) {
            return $respuesta(self::INVALIDO, "La mesa {$numero} no existe en el catálogo.", ['errores' => ['mesa' => ['Mesa no encontrada.']]]);
        }

        if (! $this->alcance->puedeRegistrar($user, $mesa)) {
            return $respuesta(self::NO_AUTORIZADO, "No tiene asignada la mesa {$numero}.");
        }

        $estado = $estados[$datos['estado']];
        $votos = collect($datos['votos'])->map(fn ($v) => (int) $v);
        $emitidos = $votos->sum() + (int) $datos['votos_blancos'] + (int) $datos['votos_nulos'] + (int) ($datos['votos_impugnados'] ?? 0);
        $electores = $datos['electores_habiles'] ?? $mesa->electores_habiles;

        if ($estado->computa && $electores && $emitidos > $electores) {
            $msg = "Total emitidos ({$emitidos}) supera a los electores hábiles ({$electores}). Revise el acta o márquela como Observada.";

            return $respuesta(self::INVALIDO, $msg, ['errores' => ['votos' => [$msg]]]);
        }

        return DB::transaction(function () use ($datos, $user, $origen, $mesa, $estado, $votos, $candidatos, $uuid, $respuesta) {
            /** @var Acta|null $acta */
            $acta = Acta::query()->with('votos')->where('mesa_id', $mesa->id)->lockForUpdate()->first();

            if ($acta && $acta->uuid !== $uuid && ! $user->can('actas.editar') && $acta->registrado_por !== $user->id) {
                return $respuesta(self::CONFLICTO, "La mesa {$mesa->numero} ya tiene un acta registrada por otro usuario. Comuníquese con la oficina.", ['acta' => $acta]);
            }

            if (! empty($datos['electores_habiles']) && (int) $datos['electores_habiles'] !== (int) $mesa->electores_habiles) {
                $mesa->update(['electores_habiles' => (int) $datos['electores_habiles']]);
            }

            $nuevos = [
                'estado' => $estado->nombre,
                'votos' => $votos->all(),
                'votos_blancos' => (int) $datos['votos_blancos'],
                'votos_nulos' => (int) $datos['votos_nulos'],
                'votos_impugnados' => (int) ($datos['votos_impugnados'] ?? 0),
                'observaciones' => $datos['observaciones'] ?? null,
            ];
            $anteriores = $acta ? $this->snapshot($acta) : null;

            if ($anteriores == $nuevos) {
                return $respuesta(self::SIN_CAMBIOS, "Mesa {$mesa->numero}: sin cambios.", ['acta' => $acta]);
            }

            $acta ??= new Acta(['mesa_id' => $mesa->id, 'uuid' => $uuid ?? (string) Str::uuid()]);
            $acta->fill([
                'estado_acta_id' => $estado->id,
                'votos_blancos' => $nuevos['votos_blancos'],
                'votos_nulos' => $nuevos['votos_nulos'],
                'votos_impugnados' => $nuevos['votos_impugnados'],
                'observaciones' => $nuevos['observaciones'],
                'origen' => $origen,
                'registrado_por' => $user->id,
                'capturado_en' => $datos['capturado_en'] ?? now(),
                'sincronizado_en' => now(),
                'version' => $acta->exists ? $acta->version + 1 : 1,
            ]);
            if ($uuid) {
                $acta->uuid = $uuid;
            }
            $acta->save();

            foreach ($votos as $codigo => $cantidad) {
                $acta->votos()->updateOrCreate(['candidato_id' => $candidatos[$codigo]], ['votos' => $cantidad]);
            }

            ActaHistorial::query()->create([
                'acta_id' => $acta->id,
                'user_id' => $user->id,
                'accion' => $anteriores ? 'actualizada' : 'creada',
                'origen' => $origen,
                'datos_anteriores' => $anteriores,
                'datos_nuevos' => $nuevos,
            ]);

            return $respuesta(self::OK, "Mesa {$mesa->numero}: acta ".($anteriores ? 'actualizada' : 'registrada').'.', ['acta' => $acta->fresh(['votos.candidato', 'estado'])]);
        });
    }

    /**
     * @return array{estado: string, votos: array<string, int>, votos_blancos: int, votos_nulos: int, votos_impugnados: int, observaciones: string|null}
     */
    public function snapshot(Acta $acta): array
    {
        $acta->loadMissing('votos.candidato', 'estado');

        return [
            'estado' => $acta->estado->nombre,
            'votos' => $acta->votos->mapWithKeys(fn ($v) => [$v->candidato->codigo => (int) $v->votos])->sortKeys()->all(),
            'votos_blancos' => (int) $acta->votos_blancos,
            'votos_nulos' => (int) $acta->votos_nulos,
            'votos_impugnados' => (int) $acta->votos_impugnados,
            'observaciones' => $acta->observaciones,
        ];
    }
}
