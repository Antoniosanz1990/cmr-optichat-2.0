<?php

namespace App\Http\Controllers;

use App\Models\Conversacion;
use App\Models\Mensaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

class MensajeController extends Controller
{
    /**
     * POST /conversaciones/{conversacion}/mensajes
     * Enviar mensaje de texto (outbound) por WhatsApp Cloud API y guardarlo en BD.
     * REGLA: Si la última interacción inbound supera 24h -> bloquear mensaje libre y exigir plantilla.
     */
    public function store(Request $request, Conversacion $conversacion)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:4096'],
        ]);

        $conversacion->load(['optica', 'contacto']);
        $optica   = $conversacion->optica;
        $contacto = $conversacion->contacto;

        $respond = function (bool $ok, string $msg, ?Mensaje $mensaje = null, int $statusCode = 200, array $extra = []) use ($request) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(array_merge([
                    'ok'      => $ok,
                    'message' => $msg,
                    'mensaje' => $mensaje ? [
                        'id'         => $mensaje->id,
                        'direction'  => $mensaje->direction,
                        'type'       => $mensaje->type,
                        'body_text'  => $mensaje->body_text,
                        'status'     => $mensaje->status,
                        'created_at' => optional($mensaje->created_at)->toIso8601String(),
                    ] : null,
                ], $extra), $statusCode);
            }

            return $ok ? back()->with('success', $msg) : back()->with('error', $msg);
        };

        if (!$optica || !$contacto) {
            return $respond(false, 'No se encontró la óptica o el contacto asociados a la conversación.', null, 422);
        }

        $phoneNumberId = $optica->whatsapp_phone_number_id ?? null;
        $accessToken   = $optica->whatsapp_token ?? null;

        if (!$phoneNumberId || !$accessToken) {
            return $respond(false, 'La óptica no tiene configurado el número de WhatsApp o el token de acceso.', null, 422);
        }

        if (empty($contacto->telefono_e164)) {
            return $respond(false, 'El contacto no tiene teléfono E.164 configurado.', null, 422);
        }

        // ✅ REGLA 24 HORAS
        $lastInbound = Mensaje::query()
            ->where('conversacion_id', $conversacion->id)
            ->where('direction', 'inbound')
            ->orderByDesc('timestamp_wa')
            ->orderByDesc('created_at')
            ->first();

        $outside24h = true;
        if ($lastInbound) {
            $base = $lastInbound->timestamp_wa ?? $lastInbound->created_at;
            $outside24h = Carbon::parse($base)->lt(now()->subHours(24));
        }

        if ($outside24h) {
            return $respond(
                false,
                'No se puede enviar mensaje libre: la última interacción recibida supera 24 horas. Usa una plantilla para iniciar la conversación.',
                null,
                422,
                ['requires_template' => true]
            );
        }

        $bodyText = trim($data['body']);
        if ($bodyText === '') {
            return $respond(false, 'El cuerpo del mensaje está vacío.', null, 422);
        }

        $to  = ltrim($contacto->telefono_e164, '+');
        $url = "https://graph.facebook.com/v20.0/{$phoneNumberId}/messages";

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $to,
            'type'              => 'text',
            'text'              => ['body' => $bodyText],
        ];

        // Anti doble envío
        $fingerprint = sha1(implode('|', [
            'conv:' . $conversacion->id,
            'to:' . $to,
            'body:' . $bodyText,
        ]));
        $lockKey = "wa_send_lock:{$fingerprint}";

        if (!Cache::add($lockKey, 1, now()->addSeconds(4))) {
            $ultimo = Mensaje::query()
                ->where('conversacion_id', $conversacion->id)
                ->where('direction', 'outbound')
                ->where('type', 'text')
                ->where('body_text', $bodyText)
                ->where('created_at', '>=', now()->subSeconds(15))
                ->latest('id')
                ->first();

            return $respond(true, 'Mensaje ya procesado (evitando duplicado).', $ultimo, 200);
        }

        Log::info('WA SEND TEXT REQUEST', [
            'url'             => $url,
            'optica_id'       => $optica->id,
            'conversacion_id' => $conversacion->id,
            'contacto_id'     => $contacto->id,
            'to'              => $to,
            'payload'         => $payload,
        ]);

        try {
            $response = Http::withToken($accessToken)->acceptJson()->post($url, $payload);
            $responseBody = $response->json();

            Log::info('WA SEND TEXT RESPONSE', [
                'http_status' => $response->status(),
                'body'        => $responseBody,
            ]);

            if (!$response->successful()) {
                $msgErr = $responseBody['error']['message'] ?? $response->body();
                $mensajeFail = Mensaje::create([
                    'optica_id'       => $optica->id,
                    'conversacion_id' => $conversacion->id,
                    'contacto_id'     => $contacto->id,
                    'wa_message_id'   => null,
                    'direction'       => 'outbound',
                    'type'            => 'text',
                    'body_text'       => $bodyText,
                    'payload'         => json_encode($responseBody, JSON_UNESCAPED_UNICODE),
                    'status'          => 'failed',
                    'error_code'      => $responseBody['error']['code'] ?? null,
                    'error_message'   => Str::limit((string)$msgErr, 900),
                    'timestamp_wa'    => now(),
                ]);

                return $respond(false, 'No se pudo enviar el mensaje a WhatsApp.', $mensajeFail, 502);
            }

            $waMessageId = $responseBody['messages'][0]['id'] ?? null;

            $mensaje = Mensaje::create([
                'optica_id'       => $optica->id,
                'conversacion_id' => $conversacion->id,
                'contacto_id'     => $contacto->id,
                'wa_message_id'   => $waMessageId,
                'direction'       => 'outbound',
                'type'            => 'text',
                'body_text'       => $bodyText,
                'payload'         => json_encode($responseBody, JSON_UNESCAPED_UNICODE),
                'status'          => 'sent',
                'error_code'      => null,
                'error_message'   => null,
                'timestamp_wa'    => now(),
            ]);

            $conversacion->update(['ultimo_mensaje_at' => $mensaje->created_at]);

            return $respond(true, 'Mensaje enviado correctamente.', $mensaje, 200);
        } catch (\Throwable $e) {
            Log::error('WA SEND TEXT EXCEPTION', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            $mensajeFail = Mensaje::create([
                'optica_id'       => $optica->id,
                'conversacion_id' => $conversacion->id,
                'contacto_id'     => $contacto->id,
                'wa_message_id'   => null,
                'direction'       => 'outbound',
                'type'            => 'text',
                'body_text'       => $bodyText,
                'payload'         => null,
                'status'          => 'failed',
                'error_code'      => null,
                'error_message'   => Str::limit($e->getMessage(), 900),
                'timestamp_wa'    => now(),
            ]);

            return $respond(false, 'Ocurrió un error enviando el mensaje. Revisa los logs.', $mensajeFail, 500);
        }
    }

    /**
     * POST /conversaciones/{conversacion}/template
     * ✅ PARCHADO (comportamiento igual a tu script):
     * - Si el template tiene HEADER=IMAGE/VIDEO/DOCUMENT y NO mandas components:
     *   - toma el example.header_handle del template
     *   - si es URL: descarga y re-sube a /media => obtiene media_id
     *   - envía components header con {id: media_id}
     * - Si el BODY tiene {{n}} y NO mandas components: arma parameters ({{1}}=nombre/"cliente")
     */
    public function sendTemplate(Request $request, Conversacion $conversacion)
    {
        $data = $request->validate([
            'template_name' => ['required','string','max:255'],
            'language'      => ['required','string','max:20'],
            'components'    => ['nullable','array'],
        ]);

        $conversacion->load(['optica', 'contacto']);
        $optica   = $conversacion->optica;
        $contacto = $conversacion->contacto;

        $respond = function (bool $ok, string $msg, ?Mensaje $mensaje = null, int $statusCode = 200, array $extra = []) use ($request) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(array_merge([
                    'ok'      => $ok,
                    'message' => $msg,
                    'mensaje' => $mensaje ? [
                        'id'         => $mensaje->id,
                        'direction'  => $mensaje->direction,
                        'type'       => $mensaje->type,
                        'body_text'  => $mensaje->body_text,
                        'status'     => $mensaje->status,
                        'created_at' => optional($mensaje->created_at)->toIso8601String(),
                    ] : null,
                ], $extra), $statusCode);
            }

            return $ok ? back()->with('success', $msg) : back()->with('error', $msg);
        };

        if (!$optica || !$contacto) {
            return $respond(false, 'No se encontró la óptica o el contacto asociados a la conversación.', null, 422);
        }

        $phoneNumberId = $optica->whatsapp_phone_number_id ?? null;
        $accessToken   = $optica->whatsapp_token ?? null;
        $wabaId        = $optica->waba_id ?? null;

        if (!$phoneNumberId || !$accessToken || !$wabaId) {
            return $respond(false, 'Falta phone_number_id, whatsapp_token o waba_id en la óptica.', null, 422);
        }

        if (empty($contacto->telefono_e164)) {
            return $respond(false, 'El contacto no tiene teléfono E.164 configurado.', null, 422);
        }

        $templateName = trim($data['template_name']);
        $languageCode = trim($data['language']);
        $to           = ltrim($contacto->telefono_e164, '+');

        // Anti doble click
        $fingerprint = sha1(implode('|', [
            'template',
            'conv:' . $conversacion->id,
            'to:' . $to,
            'name:' . $templateName,
            'lang:' . $languageCode,
            'components:' . json_encode($data['components'] ?? []),
        ]));
        $lockKey = "wa_tpl_lock:{$fingerprint}";

        if (!Cache::add($lockKey, 1, now()->addSeconds(6))) {
            $ultimo = Mensaje::query()
                ->where('conversacion_id', $conversacion->id)
                ->where('direction', 'outbound')
                ->where('type', 'template')
                ->where('body_text', 'like', '[TEMPLATE] '.$templateName.'%')
                ->where('created_at', '>=', now()->subSeconds(30))
                ->latest('id')
                ->first();

            return $respond(true, 'Plantilla ya procesada (evitando duplicado).', $ultimo, 200);
        }

        $metaTpl = null;
        $components = $data['components'] ?? [];

        // ✅ Auto-build components si no vienen desde frontend
        if (empty($components)) {
            $metaTpl = $this->getTemplateDefinition($accessToken, $wabaId, $templateName, $languageCode);
            if (!$metaTpl['ok']) {
                return $respond(false, 'Meta no encontró ese template o no se pudo consultar.', null, 422, ['meta' => $metaTpl]);
            }

            $languageCode = $metaTpl['language'] ?: $languageCode;

            $components = $this->autoBuildComponentsFromTemplate(
                accessToken: $accessToken,
                phoneNumberId: $phoneNumberId,
                wabaId: $wabaId,
                templateName: $templateName,
                languageCode: $languageCode,
                tpl: $metaTpl,
                contactoNombre: $contacto->nombre ?? ($contacto->name ?? null),
            );

            if (isset($components['ok']) && $components['ok'] === false) {
                return $respond(false, $components['message'] ?? 'No se pudo construir components.', null, 422, ['meta' => $metaTpl, 'detail' => $components]);
            }
        }

        $url = "https://graph.facebook.com/v20.0/{$phoneNumberId}/messages";

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $to,
            'type'              => 'template',
            'template'          => [
                'name'     => $templateName,
                'language' => ['code' => $languageCode],
            ],
        ];

        if (!empty($components)) {
            $payload['template']['components'] = $components;
        }

        Log::info('WA SEND TEMPLATE REQUEST', [
            'url'             => $url,
            'optica_id'       => $optica->id,
            'conversacion_id' => $conversacion->id,
            'contacto_id'     => $contacto->id,
            'to'              => $to,
            'payload'         => $payload,
            'meta_tpl'        => $metaTpl,
        ]);

        try {
            $response = Http::withToken($accessToken)->acceptJson()->post($url, $payload);
            $responseBody = $response->json();

            Log::info('WA SEND TEMPLATE RESPONSE', [
                'http_status' => $response->status(),
                'body'        => $responseBody,
            ]);

            if (!$response->successful()) {
                $msgErr = $responseBody['error']['message'] ?? $response->body();

                $mensajeFail = Mensaje::create([
                    'optica_id'       => $optica->id,
                    'conversacion_id' => $conversacion->id,
                    'contacto_id'     => $contacto->id,
                    'wa_message_id'   => null,
                    'direction'       => 'outbound',
                    'type'            => 'template',
                    'body_text'       => '[TEMPLATE] ' . $templateName,
                    'payload'         => json_encode(['payload'=>$payload, 'response'=>$responseBody], JSON_UNESCAPED_UNICODE),
                    'status'          => 'failed',
                    'error_code'      => $responseBody['error']['code'] ?? null,
                    'error_message'   => Str::limit((string)$msgErr, 900),
                    'timestamp_wa'    => now(),
                ]);

                return $respond(false, 'No se pudo enviar la plantilla a WhatsApp.', $mensajeFail, 422, [
                    'meta_error' => $responseBody['error'] ?? $responseBody,
                ]);
            }

            $waMessageId = $responseBody['messages'][0]['id'] ?? null;

            $mensaje = Mensaje::create([
                'optica_id'       => $optica->id,
                'conversacion_id' => $conversacion->id,
                'contacto_id'     => $contacto->id,
                'wa_message_id'   => $waMessageId,
                'direction'       => 'outbound',
                'type'            => 'template',
                'body_text'       => '[TEMPLATE] ' . $templateName,
                'payload'         => json_encode(['payload'=>$payload, 'response'=>$responseBody], JSON_UNESCAPED_UNICODE),
                'status'          => 'sent',
                'error_code'      => null,
                'error_message'   => null,
                'timestamp_wa'    => now(),
            ]);

            $conversacion->update(['ultimo_mensaje_at' => $mensaje->created_at]);

            return $respond(true, 'Plantilla enviada correctamente.', $mensaje, 200);
        } catch (\Throwable $e) {
            Log::error('WA SEND TEMPLATE EXCEPTION', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            $mensajeFail = Mensaje::create([
                'optica_id'       => $optica->id,
                'conversacion_id' => $conversacion->id,
                'contacto_id'     => $contacto->id,
                'wa_message_id'   => null,
                'direction'       => 'outbound',
                'type'            => 'template',
                'body_text'       => '[TEMPLATE] ' . $templateName,
                'payload'         => null,
                'status'          => 'failed',
                'error_code'      => null,
                'error_message'   => Str::limit($e->getMessage(), 900),
                'timestamp_wa'    => now(),
            ]);

            return $respond(false, 'Ocurrió un error enviando la plantilla. Revisa los logs.', $mensajeFail, 500);
        }
    }

    /**
     * GET /conversaciones/{conversacion}/templates-approved
     * Devuelve plantillas APPROVED desde Meta usando optica->waba_id
     */
    public function templatesApproved(Request $request, Conversacion $conversacion)
    {
        $conversacion->load(['optica']);
        $optica = $conversacion->optica;

        if (!$optica) {
            return response()->json(['ok' => false, 'message' => 'No se encontró la óptica.'], 422);
        }

        $accessToken = $optica->whatsapp_token ?? null;
        $wabaId      = $optica->waba_id ?? null;

        if (!$accessToken || !$wabaId) {
            return response()->json([
                'ok' => false,
                'message' => 'Falta whatsapp_token o waba_id en la óptica.',
            ], 422);
        }

        $cacheKey = "wa_templates_approved:{$wabaId}";

        try {
            $items = Cache::remember($cacheKey, now()->addSeconds(45), function () use ($wabaId, $accessToken) {
                $res = Http::withToken($accessToken)
                    ->acceptJson()
                    ->get("https://graph.facebook.com/v20.0/{$wabaId}/message_templates", [
                        'fields' => 'name,status,language,category,components',
                        'limit'  => 200,
                    ]);

                $json = $res->json();

                if (!$res->successful()) {
                    Log::warning('WA TEMPLATES LIST FAILED', [
                        'http_status' => $res->status(),
                        'body' => $json,
                    ]);
                    return [];
                }

                $data = $json['data'] ?? [];
                $approved = array_values(array_filter($data, function ($t) {
                    return strtoupper($t['status'] ?? '') === 'APPROVED';
                }));

                return array_map(function ($t) {
                    return [
                        'name'       => $t['name'] ?? '',
                        'language'   => $t['language'] ?? '',
                        'category'   => $t['category'] ?? '',
                        'status'     => $t['status'] ?? '',
                        'components' => $t['components'] ?? [],
                    ];
                }, $approved);
            });

            return response()->json([
                'ok'    => true,
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            Log::error('WA TEMPLATES LIST EXCEPTION', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Error consultando plantillas en Meta. Revisa logs.',
            ], 500);
        }
    }

    /* ===========================
     * Helpers privados (PARCHADOS)
     * =========================== */

    private function getTemplateDefinition(string $accessToken, string $wabaId, string $templateName, string $languageCode): array
    {
        // ✅ Mejor que listar 200 y filtrar: pedir por name y language
        $res = Http::withToken($accessToken)
            ->acceptJson()
            ->get("https://graph.facebook.com/v20.0/{$wabaId}/message_templates", [
                'name'     => $templateName,
                'language' => $languageCode,
                'fields'   => 'name,status,language,category,components',
                'limit'    => 1,
            ]);

        $json = $res->json();

        if (!$res->successful()) {
            return ['ok' => false, 'http_status' => $res->status(), 'body' => $json];
        }

        $tpl = $json['data'][0] ?? null;
        if (!$tpl) {
            // fallback: buscar solo por name (por si language te lo mandan distinto ej: en_US)
            $res2 = Http::withToken($accessToken)->acceptJson()->get(
                "https://graph.facebook.com/v20.0/{$wabaId}/message_templates",
                ['name' => $templateName, 'fields' => 'name,status,language,category,components', 'limit' => 5]
            );
            $json2 = $res2->json();
            if (!$res2->successful()) return ['ok' => false, 'http_status' => $res2->status(), 'body' => $json2];
            $tpl = $json2['data'][0] ?? null;
            if (!$tpl) return ['ok' => false, 'error' => 'TEMPLATE_NOT_FOUND', 'body' => $json2];
        }

        $componentsDef = $tpl['components'] ?? [];

        $headerFormat = null;
        $headerHandle = null;
        $expectedBodyParams = 0;

        foreach ($componentsDef as $comp) {
            $type = strtoupper($comp['type'] ?? '');

            if ($type === 'HEADER') {
                $fmt = strtoupper($comp['format'] ?? '');
                if (in_array($fmt, ['IMAGE','VIDEO','DOCUMENT','TEXT'], true)) {
                    $headerFormat = $fmt;
                    if (!empty($comp['example']['header_handle'][0])) {
                        $headerHandle = $comp['example']['header_handle'][0];
                    }
                }
            }

            if ($type === 'BODY') {
                $text = (string)($comp['text'] ?? '');
                if ($text !== '' && preg_match_all('/\{\{\d+\}\}/', $text, $m)) {
                    $expectedBodyParams = max($expectedBodyParams, count($m[0]));
                }
            }
        }

        return [
            'ok' => true,
            'name' => $tpl['name'] ?? $templateName,
            'language' => $tpl['language'] ?? $languageCode,
            'status' => $tpl['status'] ?? null,
            'category' => $tpl['category'] ?? null,
            'components_def' => $componentsDef,
            'header_format' => $headerFormat,
            'header_needs_media' => in_array($headerFormat, ['IMAGE','VIDEO','DOCUMENT'], true),
            'header_handle_example' => $headerHandle,
            'expected_body_params' => $expectedBodyParams,
        ];
    }

    private function autoBuildComponentsFromTemplate(
        string $accessToken,
        string $phoneNumberId,
        string $wabaId,
        string $templateName,
        string $languageCode,
        array $tpl,
        ?string $contactoNombre = null
    ) {
        $components = [];

        // HEADER MEDIA: ✅ igual que tu script (si es URL => bajar y re-subir)
        $headerFormat = $tpl['header_format'] ?? null;
        $needsMedia = !empty($tpl['header_needs_media']);

        if ($needsMedia) {
            $mediaKey = strtolower((string)$headerFormat); // image|video|document

            $mediaId = Cache::remember(
                "tpl_header_media_id:{$wabaId}:{$templateName}:{$languageCode}",
                now()->addHours(6),
                function () use ($accessToken, $phoneNumberId, $tpl, $mediaKey) {
                    $handle = $tpl['header_handle_example'] ?? null;
                    if (!$handle) return null;

                    // Si ya es id
                    if (!preg_match('/^https?:\/\//i', $handle)) {
                        return $handle;
                    }

                    // Si es URL: descargar
                    $bin = Http::timeout(25)->get($handle);
                    if (!$bin->successful()) {
                        // aquí suele ser 403 (URL no pública / expirada)
                        return null;
                    }

                    $tmp = storage_path('app/tmp_tpl_header_' . sha1($handle) . '.bin');
                    @file_put_contents($tmp, $bin->body());

                    $upload = Http::withToken($accessToken)
                        ->attach('file', file_get_contents($tmp), 'header.' . ($mediaKey === 'image' ? 'jpg' : 'bin'))
                        ->acceptJson()
                        ->post("https://graph.facebook.com/v20.0/{$phoneNumberId}/media", [
                            'messaging_product' => 'whatsapp',
                        ])->json();

                    @unlink($tmp);

                    return $upload['id'] ?? null;
                }
            );

            if (!$mediaId) {
                return [
                    'ok' => false,
                    'message' => "El template exige HEADER={$headerFormat} pero no se pudo resolver el media del example (probable URL 403).",
                    'header_handle_example' => $tpl['header_handle_example'] ?? null,
                ];
            }

            $components[] = [
                'type' => 'header',
                'parameters' => [[
                    'type' => $mediaKey,
                    $mediaKey => ['id' => $mediaId],
                ]],
            ];
        }

        // BODY params: {{1}} = nombre, el resto vacío
        $expected = intval($tpl['expected_body_params'] ?? 0);
        if ($expected > 0) {
            $name = trim((string)($contactoNombre ?? ''));
            if ($name === '') $name = 'cliente';

            $params = [];
            $params[] = ['type' => 'text', 'text' => $name];
            while (count($params) < $expected) {
                $params[] = ['type' => 'text', 'text' => ''];
            }

            $components[] = [
                'type' => 'body',
                'parameters' => $params,
            ];
        }

        return $components;
    }
}
