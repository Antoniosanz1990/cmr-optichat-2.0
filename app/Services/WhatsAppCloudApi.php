<?php

namespace App\Services;

use App\Models\Optica;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class WhatsAppCloudApi
{
    private string $graphVersion = 'v20.0';

    /**
     * Obtiene configuración Meta de la óptica
     */
    private function cfg(int $opticaId): Optica
    {
        return Optica::query()
            ->select([
                'id',
                'whatsapp_phone_number_id',
                'meta_access_token',
                'waba_id',
            ])
            ->where('id', $opticaId)
            ->firstOrFail();
    }

    private function graphUrl(string $path): string
    {
        return "https://graph.facebook.com/{$this->graphVersion}/{$path}";
    }

    /**
     * Enviar mensaje de texto simple por WhatsApp Cloud API
     */
    public function sendText(int $opticaId, string $toE164, string $text): array
    {
        $o = $this->cfg($opticaId);

        if (!$o->whatsapp_phone_number_id || !$o->meta_access_token) {
            return ['ok' => false, 'error' => 'META_CONFIG_MISSING'];
        }

        $url = $this->graphUrl("{$o->whatsapp_phone_number_id}/messages");

        $res = Http::withToken($o->meta_access_token)
            ->acceptJson()
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'to'                => $toE164,  // Ej: +573001234567
                'type'              => 'text',
                'text'              => ['body' => $text],
            ]);

        return [
            'ok' => $res->successful(),
            'http_status' => $res->status(),
            'body' => $res->json(),
        ];
    }

    /**
     * Enviar plantilla (modo simple, manual components)
     */
    public function sendTemplate(
        int $opticaId,
        string $toE164,
        string $name,
        string $language,
        array $components = []
    ): array {
        $o = $this->cfg($opticaId);

        if (!$o->whatsapp_phone_number_id || !$o->meta_access_token) {
            return ['ok' => false, 'error' => 'META_CONFIG_MISSING'];
        }

        $url = $this->graphUrl("{$o->whatsapp_phone_number_id}/messages");

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $toE164,
            'type'              => 'template',
            'template'          => [
                'name'     => $name,
                'language' => ['code' => $language],
            ],
        ];

        if (!empty($components)) {
            $payload['template']['components'] = $components;
        }

        $res = Http::withToken($o->meta_access_token)->acceptJson()->post($url, $payload);

        return [
            'ok' => $res->successful(),
            'http_status' => $res->status(),
            'body' => $res->json(),
            'payload' => $payload,
        ];
    }

    /**
     * ===========================
     * NUEVO: Envío de plantilla "inteligente"
     * - Inspecciona definición real del template en Meta
     * - Detecta si HEADER exige IMAGE/VIDEO/DOCUMENT
     * - Detecta cuántas variables exige el BODY ({{1}}..{{n}})
     * - Sube media si se requiere (o usa example header_handle si existe)
     * - Construye components automáticamente
     * ===========================
     *
     * $bodyValues: array de strings en orden para {{1}}, {{2}}, ...
     * $headerMode: auto|upload|template|none
     */
    public function sendTemplateSmart(
        int $opticaId,
        string $toE164,
        string $templateName,
        string $language,
        array $bodyValues = [],
        string $headerMode = 'auto',
        ?UploadedFile $headerFile = null
    ): array {
        $o = $this->cfg($opticaId);

        if (!$o->whatsapp_phone_number_id || !$o->meta_access_token || !$o->waba_id) {
            return ['ok' => false, 'error' => 'META_CONFIG_MISSING_WABA'];
        }

        // 1) Inspeccionar template en Meta (usa language exacto)
        $tplInfo = $this->inspectTemplate($o->meta_access_token, $o->waba_id, $templateName, $language);
        if (!$tplInfo['ok']) return $tplInfo;

        // Si Meta devuelve language exacto (ej en_US), úsalo
        $realLang = $tplInfo['language'] ?: $language;

        // 2) Validar body params requeridos
        $expectedBodyParams = $tplInfo['expected_body_params'];
        if ($expectedBodyParams > 0 && count($bodyValues) < $expectedBodyParams) {
            return [
                'ok' => false,
                'error' => 'BODY_PARAMS_MISSING',
                'expected' => $expectedBodyParams,
                'received' => count($bodyValues),
            ];
        }

        // 3) Resolver header media si se requiere
        $components = [];

        if ($tplInfo['header_needs_media']) {
            if ($headerMode === 'none') {
                return [
                    'ok' => false,
                    'error' => 'HEADER_REQUIRED',
                    'header_format' => $tplInfo['header_format'],
                ];
            }

            $media = $this->resolveHeaderMedia(
                token: $o->meta_access_token,
                phoneNumberId: $o->whatsapp_phone_number_id,
                headerFormat: $tplInfo['header_format'],
                headerMode: $headerMode,
                headerFile: $headerFile,
                exampleHandle: $tplInfo['header_handle_example']
            );

            if (!$media['ok']) return $media;

            $components[] = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => strtolower($tplInfo['header_format']),
                        strtolower($tplInfo['header_format']) => $media['media'],
                    ]
                ],
            ];
        }

        // 4) BODY params si aplica
        if ($expectedBodyParams > 0) {
            $params = [];
            for ($i = 0; $i < $expectedBodyParams; $i++) {
                $params[] = ['type' => 'text', 'text' => (string)$bodyValues[$i]];
            }

            $components[] = [
                'type' => 'body',
                'parameters' => $params,
            ];
        }

        // 5) Enviar plantilla con components construidos
        return $this->sendTemplate($opticaId, $toE164, $templateName, $realLang, $components);
    }

    /**
     * Consulta definición de template: header format, example header_handle, body vars
     */
    private function inspectTemplate(string $token, string $wabaId, string $templateName, string $language): array
    {
        $url = $this->graphUrl("{$wabaId}/message_templates");

        $res = Http::withToken($token)->acceptJson()->get($url, [
            'name'     => $templateName,
            'language' => $language,
            'fields'   => 'name,language,status,components',
            'limit'    => 5,
        ]);

        $json = $res->json();
        $tpl = $json['data'][0] ?? null;

        if (!$res->successful() || !$tpl) {
            return [
                'ok' => false,
                'error' => 'TEMPLATE_NOT_FOUND',
                'http_status' => $res->status(),
                'body' => $json,
            ];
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

                    // OJO: Meta suele traer example.header_handle[0] cuando hay media
                    if (!empty($comp['example']['header_handle'][0])) {
                        $headerHandle = $comp['example']['header_handle'][0];
                    }
                }
            }

            if ($type === 'BODY') {
                // Conteo de {{n}} por texto (más confiable que "example_total" inexistente)
                $text = (string)($comp['text'] ?? '');
                if ($text !== '' && preg_match_all('/\{\{\d+\}\}/', $text, $m)) {
                    $expectedBodyParams = max($expectedBodyParams, count($m[0]));
                }
            }
        }

        return [
            'ok' => true,
            'name' => $tpl['name'] ?? $templateName,
            'language' => $tpl['language'] ?? $language,
            'status' => $tpl['status'] ?? null,
            'header_format' => $headerFormat,
            'header_needs_media' => in_array($headerFormat, ['IMAGE','VIDEO','DOCUMENT'], true),
            'header_handle_example' => $headerHandle,
            'expected_body_params' => $expectedBodyParams,
            'components_def' => $componentsDef,
        ];
    }

    /**
     * Sube media a /{phoneNumberId}/media o usa example handle si existe
     * Devuelve ['ok'=>true,'media'=>['id'=>'...']] o error
     */
    private function resolveHeaderMedia(
        string $token,
        string $phoneNumberId,
        string $headerFormat,
        string $headerMode,
        ?UploadedFile $headerFile,
        ?string $exampleHandle
    ): array {
        // 1) usar ejemplo del template
        if ($headerMode === 'template') {
            if (!$exampleHandle) {
                return ['ok'=>false,'error'=>'HEADER_EXAMPLE_NOT_FOUND'];
            }
            // puede ser id o link; Meta lo suele dar como handle usable
            if (preg_match('/^https?:\/\//i', $exampleHandle)) {
                return ['ok'=>true,'media'=>['link'=>$exampleHandle]];
            }
            return ['ok'=>true,'media'=>['id'=>$exampleHandle]];
        }

        // 2) upload directo
        $hasUpload = $headerFile && $headerFile->isValid();

        if ($headerMode === 'upload') {
            if (!$hasUpload) return ['ok'=>false,'error'=>'HEADER_FILE_MISSING'];
            return $this->uploadMedia($token, $phoneNumberId, $headerFile);
        }

        // 3) auto: si hay archivo úsalo, si no usa example
        if ($hasUpload) {
            return $this->uploadMedia($token, $phoneNumberId, $headerFile);
        }

        if ($exampleHandle) {
            if (preg_match('/^https?:\/\//i', $exampleHandle)) {
                return ['ok'=>true,'media'=>['link'=>$exampleHandle]];
            }
            return ['ok'=>true,'media'=>['id'=>$exampleHandle]];
        }

        return [
            'ok' => false,
            'error' => 'HEADER_MEDIA_REQUIRED',
            'header_format' => $headerFormat,
        ];
    }

    /**
     * POST /{phoneNumberId}/media
     */
    private function uploadMedia(string $token, string $phoneNumberId, UploadedFile $file): array
    {
        $url = $this->graphUrl("{$phoneNumberId}/media");

        $res = Http::withToken($token)
            ->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
            ->acceptJson()
            ->post($url, [
                'messaging_product' => 'whatsapp',
            ]);

        $json = $res->json();

        if (!$res->successful()) {
            return [
                'ok' => false,
                'error' => 'MEDIA_UPLOAD_FAILED',
                'http_status' => $res->status(),
                'body' => $json,
            ];
        }

        $id = $json['id'] ?? null;

        if (!$id) {
            return [
                'ok' => false,
                'error' => 'MEDIA_UPLOAD_NO_ID',
                'body' => $json,
            ];
        }

        return ['ok'=>true,'media'=>['id'=>$id]];
    }

    /**
     * ===========================
     * NUEVO: Listar plantillas APROBADAS desde Meta (WABA)
     * ===========================
     * Retorna: ['ok'=>true,'templates'=>[...]]
     */
    public function listApprovedTemplates(int $opticaId): array
    {
        $o = $this->cfg($opticaId);

        if (!$o->meta_access_token || !$o->waba_id) {
            return ['ok' => false, 'error' => 'META_CONFIG_MISSING_WABA'];
        }

        $url = $this->graphUrl("{$o->waba_id}/message_templates");

        $res = Http::withToken($o->meta_access_token)
            ->acceptJson()
            ->get($url, [
                'fields' => 'name,language,status,category,components',
                'limit'  => 250,
            ]);

        $json = $res->json();

        if (!$res->successful()) {
            return [
                'ok' => false,
                'error' => 'META_LIST_TEMPLATES_FAILED',
                'http_status' => $res->status(),
                'body' => $json,
            ];
        }

        $data = $json['data'] ?? [];

        $approved = array_values(array_filter($data, function ($t) {
            return ($t['status'] ?? '') === 'APPROVED';
        }));

        return [
            'ok' => true,
            'templates' => $approved,
        ];
    }
}
