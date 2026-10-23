<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Draw;
use App\Models\DrawResult;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Sorteo verificable.
 *
 * 1. Se congela el padrón: todas las participaciones APROBADAS, ordenadas por ID.
 *    Se guarda la lista y su hash SHA-256 (prueba de que no se tocó después).
 * 2. Se genera una semilla de 32 bytes con random_bytes(), el generador
 *    criptográficamente seguro del sistema operativo.
 * 3. A cada participación se le asigna el número HMAC-SHA256(semilla, ID) y se
 *    ordenan de menor a mayor. Ese orden es la "tómbola" mezclada.
 * 4. Se recorren en ese orden: los primeros son ganadores y los siguientes,
 *    suplentes. Una misma cédula no puede quedar dos veces.
 *
 * Con la semilla y el padrón (ambos en el acta), cualquiera puede repetir el
 * cálculo y obtener exactamente el mismo resultado.
 */
class DrawService
{
    public function perform(User $user, ?int $prizes = null, ?int $alternates = null): Draw
    {
        $prizes ??= (int) config('sorteo.premios');
        $alternates ??= (int) config('sorteo.suplentes');

        return DB::transaction(function () use ($user, $prizes, $alternates) {
            // Bloqueo: evita que dos personas sorteen al mismo tiempo.
            $existing = Draw::where('status', Draw::VALID)->lockForUpdate()->first();
            if ($existing) {
                throw new RuntimeException('Ya existe un sorteo válido ('.$existing->code.'). Anulalo antes de realizar otro.');
            }

            $pool = Entry::approved()->orderBy('id')->get(['id', 'document_number']);
            if ($pool->isEmpty()) {
                throw new RuntimeException('No hay participaciones aprobadas para sortear.');
            }

            $poolIds = $pool->pluck('id')->all();
            $seed = bin2hex(random_bytes(32));

            $picked = self::pick($pool->map(fn ($e) => ['id' => $e->id, 'document' => $e->document_number])->all(), $seed, $prizes + $alternates);

            $draw = Draw::create([
                'code' => 'S-'.now()->format('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(2))),
                'prizes' => $prizes,
                'alternates' => $alternates,
                'pool_size' => count($poolIds),
                'pool_ids' => $poolIds,
                'pool_hash' => self::poolHash($poolIds),
                'seed' => $seed,
                'status' => Draw::VALID,
                'performed_by' => $user->id,
                'performed_at' => now(),
            ]);

            foreach ($picked as $index => $entryId) {
                $isWinner = $index < $prizes;
                DrawResult::create([
                    'draw_id' => $draw->id,
                    'entry_id' => $entryId,
                    'type' => $isWinner ? DrawResult::WINNER : DrawResult::ALTERNATE,
                    'position' => $isWinner ? $index + 1 : $index - $prizes + 1,
                ]);
            }

            ActivityLog::record('draw_performed', $draw, [
                'padron' => count($poolIds),
                'ganadores' => min($prizes, count($picked)),
                'suplentes' => max(0, count($picked) - $prizes),
            ]);

            return $draw;
        });
    }

    /** Hash del padrón: SHA-256 de los IDs separados por comas. */
    public static function poolHash(array $ids): string
    {
        return hash('sha256', implode(',', $ids));
    }

    /**
     * Ordena el padrón con HMAC-SHA256(semilla, id) y elige hasta $count
     * participaciones sin repetir cédula. Es determinista: misma semilla y
     * mismo padrón dan el mismo resultado.
     *
     * @param  array<int, array{id:int, document:string}>  $pool
     * @return array<int, int> IDs elegidos, en orden
     */
    public static function pick(array $pool, string $seed, int $count): array
    {
        $keyed = [];
        foreach ($pool as $item) {
            $keyed[] = [hash_hmac('sha256', (string) $item['id'], $seed), $item];
        }
        usort($keyed, fn ($a, $b) => strcmp($a[0], $b[0]));

        $picked = [];
        $documents = [];
        foreach ($keyed as [, $item]) {
            if (isset($documents[$item['document']])) {
                continue;
            }
            $documents[$item['document']] = true;
            $picked[] = $item['id'];
            if (count($picked) >= $count) {
                break;
            }
        }

        return $picked;
    }

    public function void(Draw $draw, string $reason): void
    {
        if (! $draw->isValid()) {
            throw new RuntimeException('Este sorteo ya está anulado.');
        }

        $draw->update(['status' => Draw::VOIDED, 'void_reason' => $reason, 'published' => false]);
        ActivityLog::record('draw_voided', $draw, ['motivo' => $reason]);
    }
}
