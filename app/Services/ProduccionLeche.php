<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\EntregaLeche;
use App\Models\Lote;
use App\Models\LoteGanado;
use App\Models\User;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProduccionLeche
{
    public function __construct(private Auditoria $auditoria) {}

    public function zona(): string
    {
        return (string) config('bovicontrol.zona', 'America/Tegucigalpa');
    }

    public function horaCorte(string $turno): string
    {
        return (string) config("bovicontrol.leche.cortes.$turno");
    }

    public function puntoCorteUtc(string $fecha, string $turno): string
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i:s', "$fecha {$this->horaCorte($turno)}", $this->zona())
            ->utc()
            ->format('Y-m-d H:i:s.u');
    }

    public function listar(array $filtros): LengthAwarePaginator
    {
        $consulta = EntregaLeche::query()->with(['lote', 'loteGanado'])
            ->select('entregas_leche.*')
            ->selectSub(
                DB::table('detalles_entregas_leche')
                    ->selectRaw('COALESCE(SUM(litros_producidos), 0)')
                    ->whereColumn('entrega_leche_id', 'entregas_leche.id'),
                'produccion_total'
            )
            ->selectSub(
                DB::table('detalles_facturas')
                    ->selectRaw('COALESCE(SUM(cantidad), 0)')
                    ->whereColumn('entrega_leche_id', 'entregas_leche.id')
                    ->where('tipo', 'LECHE')
                    ->where('aplicado', 1),
                'litros_aplicados_total'
            );

        if (isset($filtros['lote_id'])) {
            $consulta->where('lote_id', $filtros['lote_id']);
        }
        if (isset($filtros['lote_ganado_id'])) {
            $consulta->where('lote_ganado_id', $filtros['lote_ganado_id']);
        }
        if (isset($filtros['turno'])) {
            $consulta->where('turno', $filtros['turno']);
        }
        if (isset($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }
        if (isset($filtros['fecha_desde'])) {
            $consulta->where('fecha', '>=', $filtros['fecha_desde']);
        }
        if (isset($filtros['fecha_hasta'])) {
            $consulta->where('fecha', '<=', $filtros['fecha_hasta']);
        }

        return $consulta->orderByDesc('fecha')->orderByDesc('turno')->orderByDesc('id')
            ->paginate(15)->appends($filtros);
    }

    public function detalle(EntregaLeche $entrega): Collection
    {
        return DB::table('detalles_entregas_leche')
            ->where('entrega_leche_id', $entrega->id)
            ->join('animales', 'animales.id', '=', 'detalles_entregas_leche.animal_id')
            ->orderBy('detalles_entregas_leche.id')
            ->get([
                'detalles_entregas_leche.*',
                'animales.arete',
                'animales.alias',
            ]);
    }

    /**
     * @return array{produccion: string, litros_aplicados: string, litros_disponibles: string}
     */
    public function resumen(EntregaLeche $entrega): array
    {
        $produccion = BigDecimal::of((string) (DB::table('detalles_entregas_leche')
            ->where('entrega_leche_id', $entrega->id)
            ->sum('litros_producidos') ?? '0'));

        $aplicados = BigDecimal::of((string) (DB::table('detalles_facturas')
            ->where('entrega_leche_id', $entrega->id)
            ->where('tipo', 'LECHE')
            ->where('aplicado', 1)
            ->sum('cantidad') ?? '0'));

        return [
            'produccion' => (string) $produccion->toScale(6),
            'litros_aplicados' => (string) $aplicados->toScale(6),
            'litros_disponibles' => (string) $produccion->minus($aplicados)->toScale(6),
        ];
    }

    public function guardar(User $actor, array $datos, ?int $id = null): EntregaLeche
    {
        return DB::transaction(function () use ($actor, $datos, $id) {
            $this->autorizar($actor);
            $entrega = $id ? EntregaLeche::lockForUpdate()->findOrFail($id) : new EntregaLeche;
            $this->exigirBorrador($entrega);

            $grupoId = isset($datos['lote_ganado_id']) ? (int) $datos['lote_ganado_id'] : null;
            $loteId = isset($datos['lote_id']) ? (int) $datos['lote_id'] : null;
            $campo = $grupoId ? 'lote_ganado_id' : 'lote_id';
            $origen = $grupoId ? LoteGanado::query() : Lote::query();
            if (! $origen->whereKey($grupoId ?? $loteId)->where('estado', 1)->sharedLock()->first(['id'])) {
                throw ValidationException::withMessages([$campo => 'Selecciona una agrupación o ubicación activa.']);
            }

            $fecha = $datos['fecha'];
            $turno = $datos['turno'];
            $conflicto = EntregaLeche::where($campo, $grupoId ?? $loteId)
                ->where('fecha', $fecha)
                ->where('turno', $turno)
                ->where('estado', '<>', 'ANULADA')
                ->when($id, fn ($q) => $q->where('id', '<>', $id))
                ->sharedLock()
                ->first(['id']);
            if ($conflicto) {
                $this->conflicto('turno', 'Ya existe una entrega vigente para ese lote, fecha y turno.');
            }

            $detalles = $this->normalizar($loteId, $grupoId, $fecha, $turno, $datos['detalles'] ?? []);
            $campos = ['fecha', 'lote_id', 'lote_ganado_id', 'turno', 'estado'];
            $antes = $id ? $entrega->only($campos) + ['detalles' => $this->filas($entrega)->get()->all()] : null;

            $entrega->forceFill([
                'fecha' => $fecha,
                'lote_id' => $loteId,
                'lote_ganado_id' => $grupoId,
                'turno' => $turno,
                'estado' => 'BORRADOR',
                $id ? 'updated_by' : 'created_by' => $actor->id,
            ]);

            try {
                $entrega->save();
            } catch (UniqueConstraintViolationException) {
                $this->conflicto('turno', 'Ya existe una entrega vigente para ese lote, fecha y turno.');
            }

            if ($id) {
                $this->filas($entrega)->delete();
            }

            $ahora = now('UTC')->format('Y-m-d H:i:s.u');
            foreach ($detalles as $detalle) {
                DB::table('detalles_entregas_leche')->insert($detalle + [
                    'entrega_leche_id' => $entrega->id,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }

            $this->auditoria->registrar(
                'LECHE',
                $id ? 'EDITAR_BORRADOR' : 'CREAR_BORRADOR',
                $actor,
                'entregas_leche',
                $entrega->id,
                $antes,
                $entrega->only($campos) + ['detalles' => $detalles]
            );

            return $entrega->load(['lote', 'loteGanado']);
        }, 3);
    }

    public function confirmar(User $actor, int $id, string $clave): EntregaLeche
    {
        return DB::transaction(function () use ($actor, $id, $clave) {
            $this->autorizar($actor);
            $entrega = EntregaLeche::lockForUpdate()->findOrFail($id);
            $this->exigirBorrador($entrega);

            $origen = $entrega->lote_ganado_id ? LoteGanado::query() : Lote::query();
            if (! $origen->whereKey($entrega->lote_ganado_id ?? $entrega->lote_id)->where('estado', 1)->sharedLock()->first(['id'])) {
                $this->conflicto($entrega->lote_ganado_id ? 'lote_ganado_id' : 'lote_id', 'La agrupación o ubicación dejó de estar activa.');
            }

            $detalles = $this->filas($entrega)->sharedLock()->get();
            if ($detalles->isEmpty()) {
                $this->conflicto('detalles', 'Agrega al menos un detalle antes de confirmar.');
            }

            $this->validarAnimalesConfirmacion($entrega, $detalles);

            try {
                $entrega->forceFill([
                    'estado' => 'CONFIRMADA',
                    'clave_confirmacion' => strtolower($clave),
                    'updated_by' => $actor->id,
                ])->save();
            } catch (UniqueConstraintViolationException) {
                $this->conflicto('clave_confirmacion', 'La clave ya fue utilizada para confirmar otra entrega.');
            }

            $produccion = $detalles->reduce(
                fn (BigDecimal $suma, $fila) => $suma->plus($fila->litros_producidos),
                BigDecimal::zero()
            );

            $this->auditoria->registrar(
                'LECHE',
                'CONFIRMAR',
                $actor,
                'entregas_leche',
                $entrega->id,
                ['estado' => 'BORRADOR'],
                [
                    'estado' => 'CONFIRMADA',
                    'clave_confirmacion' => $entrega->clave_confirmacion,
                    'produccion' => (string) $produccion->toScale(6),
                ]
            );

            return $entrega->load(['lote', 'loteGanado']);
        }, 3);
    }

    public function anular(User $actor, int $id, string $motivo): EntregaLeche
    {
        return DB::transaction(function () use ($actor, $id, $motivo) {
            $this->autorizar($actor, 'administrar');
            $entrega = EntregaLeche::lockForUpdate()->findOrFail($id);
            if ($entrega->estado !== 'CONFIRMADA') {
                $this->conflicto('estado', 'Solo se puede anular una entrega confirmada.');
            }

            if (DB::table('entrega_semanal_origenes')->where('entrega_leche_id', $entrega->id)->sharedLock()->exists()) {
                $this->conflicto('estado', 'El ordeño forma parte de una entrega semanal registrada.');
            }

            $facturada = DB::table('detalles_facturas')
                ->where('entrega_leche_id', $entrega->id)
                ->where('tipo', 'LECHE')
                ->where('aplicado', 1)
                ->sharedLock()
                ->exists();
            if ($facturada) {
                $this->conflicto('estado', 'No se puede anular una entrega que ya tiene litros facturados.');
            }

            $cambios = [
                'estado' => 'ANULADA',
                'anulado_at' => now('UTC')->format('Y-m-d H:i:s.u'),
                'anulado_by' => $actor->id,
                'motivo_anulacion' => $motivo,
            ];
            $entrega->forceFill($cambios + ['updated_by' => $actor->id])->save();

            $this->auditoria->registrar(
                'LECHE',
                'ANULAR',
                $actor,
                'entregas_leche',
                $entrega->id,
                ['estado' => 'CONFIRMADA'],
                $cambios
            );

            return $entrega->load(['lote', 'loteGanado']);
        }, 3);
    }

    private function normalizar(?int $loteId, ?int $grupoId, string $fecha, string $turno, array $detalles): array
    {
        $ids = array_values(array_unique(array_column($detalles, 'animal_id')));
        $animales = Animal::whereKey($ids)->where('estado', 'ACTIVO')->get()->keyBy('id');
        $corte = $this->puntoCorteUtc($fecha, $turno);
        $ubicados = $this->miembros($loteId, $grupoId, $ids, $corte)->flip();

        $filas = [];
        $vistos = [];
        foreach ($detalles as $i => $detalle) {
            $animalId = (int) $detalle['animal_id'];
            if (isset($vistos[$animalId])) {
                throw ValidationException::withMessages(["detalles.$i.animal_id" => 'La vaca ya figura en esta entrega.']);
            }
            $vistos[$animalId] = true;

            $animal = $animales->get($animalId);
            if (! $animal || $animal->sexo !== 'H') {
                throw ValidationException::withMessages(["detalles.$i.animal_id" => 'Selecciona una vaca activa (hembra).']);
            }
            if ($animal->fecha_nacimiento !== null && $animal->fecha_nacimiento > $fecha) {
                throw ValidationException::withMessages(["detalles.$i.animal_id" => 'La fecha de nacimiento no puede ser posterior al día de ordeño.']);
            }
            if (! $ubicados->has($animalId)) {
                throw ValidationException::withMessages(["detalles.$i.animal_id" => 'La vaca no pertenece al lote de ganado o a la ubicación registrada para el turno.']);
            }

            $litros = BigDecimal::of((string) $detalle['litros_producidos'])->toScale(6);
            if (! $litros->isPositive()) {
                throw ValidationException::withMessages(["detalles.$i.litros_producidos" => 'Los litros deben ser mayores que cero.']);
            }

            $filas[] = [
                'animal_id' => $animalId,
                'litros_producidos' => (string) $litros,
            ];
        }

        return $filas;
    }

    private function validarAnimalesConfirmacion(EntregaLeche $entrega, Collection $detalles): void
    {
        $ids = $detalles->pluck('animal_id')->unique()->sort()->values();
        $animales = Animal::whereKey($ids->all())
            ->where('estado', 'ACTIVO')
            ->where('sexo', 'H')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($animales->count() !== $ids->count()) {
            $this->conflicto('detalles', 'Una o más vacas dejaron de estar activas o no son aptas.');
        }

        foreach ($animales as $animal) {
            if ($animal->fecha_nacimiento !== null && $animal->fecha_nacimiento > $entrega->fecha) {
                $this->conflicto('detalles', 'Una o más vacas tienen fecha de nacimiento posterior al día de ordeño.');
            }
        }

        $corte = $this->puntoCorteUtc($entrega->fecha, $entrega->turno);
        $ubicados = $this->miembros($entrega->lote_id, $entrega->lote_ganado_id, $ids->all(), $corte);

        if ($ubicados->count() !== $ids->count()) {
            $this->conflicto('detalles', 'Todas las vacas deben pertenecer al lote de ganado o a la ubicación registrada para el turno.');
        }

        $duplicado = DB::table('detalles_entregas_leche as d')
            ->join('entregas_leche as e', 'e.id', '=', 'd.entrega_leche_id')
            ->where('e.fecha', $entrega->fecha)
            ->where('e.turno', $entrega->turno)
            ->where('e.estado', 'CONFIRMADA')
            ->where('e.id', '<>', $entrega->id)
            ->whereIn('d.animal_id', $ids->all())
            ->sharedLock()
            ->first(['d.animal_id', 'e.id']);

        if ($duplicado) {
            $this->conflicto('detalles', 'Una o más vacas ya fueron confirmadas en otra entrega del mismo día y turno.');
        }
    }

    public function vacasDelLote(LoteGanado $grupo, string $fecha): Collection
    {
        return $grupo->animales()->where('animales.estado', 'ACTIVO')->where('sexo', 'H')
            ->where(fn ($q) => $q->whereNull('fecha_nacimiento')->orWhere('fecha_nacimiento', '<=', $fecha))
            ->orderBy('arete')->get(['animales.id', 'arete', 'alias']);
    }

    private function miembros(?int $loteId, ?int $grupoId, array $ids, string $corte): Collection
    {
        if ($grupoId !== null) {
            return DB::table('lote_ganado_animal')->where('lote_ganado_id', $grupoId)
                ->whereIn('animal_id', $ids)->sharedLock()->pluck('animal_id');
        }

        return DB::table('historial_lotes')->where('lote_id', $loteId)->whereIn('animal_id', $ids)
            ->where('fecha_ingreso', '<=', $corte)
            ->where(fn ($q) => $q->whereNull('fecha_salida')->orWhere('fecha_salida', '>', $corte))
            ->sharedLock()->pluck('animal_id')->unique();
    }

    private function filas(EntregaLeche $entrega): Builder
    {
        return DB::table('detalles_entregas_leche')->where('entrega_leche_id', $entrega->id)->orderBy('id');
    }

    private function exigirBorrador(EntregaLeche $entrega): void
    {
        if ($entrega->exists && $entrega->estado !== 'BORRADOR') {
            $this->conflicto('estado', 'Solo se puede editar o confirmar un borrador.');
        }
    }

    private function autorizar(User $actor, string $permiso = 'operar'): void
    {
        Gate::forUser(User::sharedLock()->findOrFail($actor->id))->authorize($permiso, EntregaLeche::class);
    }

    private function conflicto(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje])->status(409);
    }
}
