<?php

namespace App\Jobs;

use App\Models\EnvioMasivo;
use App\Models\EnvioMasivoLog;
use App\Imports\ContactosMasivosImport;
use App\Services\WhatsAppCloudApi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ProcesarEnvioMasivo implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $envioId) {}

    public function handle(WhatsAppCloudApi $wa): void
    {
        $envio = EnvioMasivo::findOrFail($this->envioId);

        $envio->update([
            'estado' => 'EN_PROCESO',
            'error'  => null,
        ]);

        $path = storage_path('app/' . ltrim((string)$envio->archivo, '/'));

        // Lee Excel
        $sheets = Excel::toArray(new ContactosMasivosImport(), $path);
        $rows = $sheets[0] ?? [];

        if (count($rows) < 2) {
            $envio->update([
                'estado' => 'ERROR',
                'error'  => 'El Excel no tiene filas suficientes (header + datos).',
            ]);
            return;
        }

        // Headers normalizados
        $header = array_map(
            fn($h) => strtolower(trim((string)$h)),
            $rows[0] ?? []
        );

        $data = array_slice($rows, 1);

        // Detecta columnas típicas
        $idxTelefono = $this->findHeaderIndex($header, ['telefono', 'teléfono', 'phone', 'celular', 'movil', 'móvil']);
        $idxNombre   = $this->findHeaderIndex($header, ['nombre', 'name', 'cliente', 'customer']);

        // Para variables (si luego quieres template con {{1}}, {{2}} desde excel)
        // Ej: columnas var1, var2, var3...
        $varIndexes = $this->findVarIndexes($header); // devuelve [1=>idx, 2=>idx, ...]

        if ($idxTelefono === null) {
            $envio->update([
                'estado' => 'ERROR',
                'error'  => 'El Excel debe tener columna telefono/teléfono/phone/celular.',
            ]);
            return;
        }

        foreach ($data as $r) {
            $telefonoRaw = (string)($r[$idxTelefono] ?? '');
            $telefonoDigits = preg_replace('/\D+/', '', $telefonoRaw);

            if (!$telefonoDigits) {
                $envio->increment('fallidos');
                EnvioMasivoLog::create([
                    'envio_masivo_id' => $envio->id,
                    'telefono'        => $telefonoRaw,
                    'nombre'          => $idxNombre !== null ? (string)($r[$idxNombre] ?? '') : null,
                    'status'          => 'FAIL',
                    'respuesta'       => 'Teléfono vacío o inválido',
                ]);
                continue;
            }

            // Normaliza a E.164
            $toE164 = $this->toE164Co($telefonoDigits);

            try {
                // Decide el tipo de envío
                $tipo = strtoupper((string)($envio->tipo ?? 'TEXT'));

                if ($tipo === 'TEMPLATE') {
                    $templateName = (string)($envio->template_name ?? '');
                    $lang         = (string)($envio->template_language ?? 'es');

                    if ($templateName === '') {
                        throw new \RuntimeException('template_name vacío en envíos_masivos');
                    }

                    // Construye bodyValues desde el Excel: var1, var2...
                    // Si no existen var1..varN, puedes usar el nombre como {{1}} por defecto:
                    $bodyValues = $this->buildBodyValues($r, $varIndexes, $idxNombre);

                    $res = $wa->sendTemplateSmart(
                        opticaId: (int)$envio->optica_id,
                        toE164: $toE164,
                        templateName: $templateName,
                        language: $lang,
                        bodyValues: $bodyValues,
                        headerMode: 'auto',
                        headerFile: null
                    );
                } else {
                    // TEXT por defecto
                    $texto = (string)($envio->texto ?? '');

                    if ($texto === '') {
                        throw new \RuntimeException('texto vacío en envíos_masivos');
                    }

                    $res = $wa->sendText(
                        (int)$envio->optica_id,
                        $toE164,
                        $texto
                    );
                }

                if (!($res['ok'] ?? false)) {
                    $envio->increment('fallidos');
                    EnvioMasivoLog::create([
                        'envio_masivo_id' => $envio->id,
                        'telefono'        => $toE164,
                        'nombre'          => $idxNombre !== null ? (string)($r[$idxNombre] ?? '') : null,
                        'status'          => 'FAIL',
                        'respuesta'       => json_encode($res, JSON_UNESCAPED_UNICODE),
                    ]);
                    continue;
                }

                $envio->increment('enviados');
                EnvioMasivoLog::create([
                    'envio_masivo_id' => $envio->id,
                    'telefono'        => $toE164,
                    'nombre'          => $idxNombre !== null ? (string)($r[$idxNombre] ?? '') : null,
                    'status'          => 'OK',
                    'respuesta'       => json_encode($res, JSON_UNESCAPED_UNICODE),
                ]);

            } catch (\Throwable $e) {
                $envio->increment('fallidos');
                EnvioMasivoLog::create([
                    'envio_masivo_id' => $envio->id,
                    'telefono'        => $toE164 ?? $telefonoRaw,
                    'nombre'          => $idxNombre !== null ? (string)($r[$idxNombre] ?? '') : null,
                    'status'          => 'FAIL',
                    'respuesta'       => $e->getMessage(),
                ]);
            }
        }

        $envio->update(['estado' => 'FINALIZADO']);
    }

    private function findHeaderIndex(array $header, array $candidates): ?int
    {
        foreach ($candidates as $c) {
            $idx = array_search(strtolower($c), $header, true);
            if ($idx !== false) return (int)$idx;
        }
        return null;
    }

    /**
     * Busca columnas var1, var2, var3... para mapear {{1}}, {{2}}, ...
     * Devuelve: [1 => idxCol, 2 => idxCol, ...]
     */
    private function findVarIndexes(array $header): array
    {
        $out = [];
        foreach ($header as $i => $h) {
            if (preg_match('/^var\s*([0-9]+)$/i', $h, $m)) {
                $n = (int)$m[1];
                if ($n >= 1) $out[$n] = (int)$i;
            }
        }
        ksort($out);
        return $out;
    }

    /**
     * Construye valores para {{1}}, {{2}}...
     * - Si existen columnas var1..varN, usa esas.
     * - Si NO existen, usa el nombre en {{1}} si hay nombre.
     */
    private function buildBodyValues(array $row, array $varIndexes, ?int $idxNombre): array
    {
        if (!empty($varIndexes)) {
            $values = [];
            foreach ($varIndexes as $n => $idx) {
                $values[] = (string)($row[$idx] ?? '');
            }
            return $values;
        }

        // Fallback: usa Nombre como {{1}} si existe
        if ($idxNombre !== null) {
            $name = trim((string)($row[$idxNombre] ?? ''));
            if ($name !== '') return [$name];
        }

        return [];
    }

    /**
     * Normaliza a E.164 Colombia:
     * - Si viene 57XXXXXXXXXX -> +57XXXXXXXXXX
     * - Si viene 3XXXXXXXXX (10 dígitos) -> +57...
     * - Si viene con 0, espacios, etc -> lo limpia
     */
    private function toE164Co(string $digits): string
    {
        $digits = ltrim($digits, '0');

        if (Str::startsWith($digits, '57')) {
            return '+' . $digits;
        }

        // Si ya trae 10 dígitos y empieza por 3 (móvil CO)
        if (strlen($digits) === 10) {
            return '+57' . $digits;
        }

        // Si trae 12 y empieza por 57 ya lo manejó arriba; otros casos:
        return '+' . $digits;
    }
}
