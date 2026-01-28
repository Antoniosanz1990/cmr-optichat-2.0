<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TemplateController extends Controller
{
    public function index(Request $request)
    {
        $optica = $request->user()->optica ?? null; // ajusta si tu user->optica_id
        if (!$optica) return back()->with('error', 'No se encontró la óptica del usuario.');

        $token = $optica->whatsapp_token ?? null;
        $wabaId = $optica->waba_id ?? null;

        if (!$token || !$wabaId) {
            return back()->with('error', 'Falta whatsapp_token o waba_id en la óptica.');
        }

        $res = Http::withToken($token)->acceptJson()->get("https://graph.facebook.com/v20.0/{$wabaId}/message_templates", [
            'fields' => 'name,status,language,category,components,quality_score',
            'limit'  => 200,
        ]);

        $json = $res->json();
        if (!$res->successful()) {
            Log::warning('META TEMPLATES LIST FAILED', ['status'=>$res->status(), 'body'=>$json]);
            return back()->with('error', 'No se pudo consultar plantillas en Meta.');
        }

        $items = $json['data'] ?? [];
        return view('plantillas.index', compact('items'));
    }

    public function create(Request $request)
    {
        // Muestra formulario
        return view('plantillas.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => ['required','string','max:512'], // Meta: lowercase + underscore recomendado
            'category'    => ['required','in:MARKETING,UTILITY,AUTHENTICATION'],
            'language'    => ['required','string','max:20'], // ej: es, es_CO, en_US (Meta suele usar es, es_CO)
            'header_type' => ['nullable','in:NONE,TEXT,IMAGE'],
            'header_text' => ['nullable','string','max:60'],
            'header_file' => ['nullable','file','mimes:jpg,jpeg,png,webp'],
            'body'        => ['required','string','max:1024'], // Meta limits dependen; 1024 es seguro
            'footer'      => ['nullable','string','max:60'],

            // Botones (opcional)
            'buttons'     => ['nullable','array','max:3'],
            'buttons.*.type'  => ['required_with:buttons','in:QUICK_REPLY,URL'],
            'buttons.*.text'  => ['required_with:buttons','string','max:25'],
            'buttons.*.url'   => ['nullable','string','max:2000'],
        ]);

        $user = $request->user();
        $optica = $user->optica ?? null; // ajusta si tu user->optica_id

        if (!$optica) return back()->with('error', 'No se encontró la óptica del usuario.');

        $token = $optica->whatsapp_token ?? null;
        $wabaId = $optica->waba_id ?? null;
        $phoneNumberId = $optica->whatsapp_phone_number_id ?? null;

        if (!$token || !$wabaId || !$phoneNumberId) {
            return back()->with('error', 'Falta whatsapp_token, waba_id o whatsapp_phone_number_id en la óptica.');
        }

        // 1) Normalizar nombre (Meta exige patrón estricto)
        $name = $this->normalizeTemplateName($data['name']);
        $category = $data['category'];
        $language = $data['language'];

        $headerType = $data['header_type'] ?? 'NONE';
        $bodyText = $data['body'];
        $footerText = $data['footer'] ?? null;

        // 2) Construir components para CREATE TEMPLATE
        $components = [];

        // HEADER
        if ($headerType === 'TEXT') {
            $headerText = trim((string)($data['header_text'] ?? ''));
            if ($headerText === '') {
                return back()->with('error', 'Si HEADER es TEXT, debes escribir el texto del header.');
            }
            $components[] = [
                'type' => 'HEADER',
                'format' => 'TEXT',
                'text' => $headerText,
            ];
        }

        if ($headerType === 'IMAGE') {
            // Meta requiere example.header_handle cuando el header es media
            $mediaId = null;

            if ($request->hasFile('header_file') && $request->file('header_file')->isValid()) {
                $upload = $this->uploadMediaToMeta($token, $phoneNumberId, $request->file('header_file'));
                if (!$upload['ok']) {
                    return back()->with('error', $upload['message'] ?? 'No se pudo subir la imagen del header.');
                }
                $mediaId = $upload['id'];
            }

            if (!$mediaId) {
                return back()->with('error', 'Para HEADER=IMAGE debes adjuntar una imagen (Meta exige example media).');
            }

            $components[] = [
                'type' => 'HEADER',
                'format' => 'IMAGE',
                'example' => [
                    'header_handle' => [$mediaId], // media id
                ],
            ];
        }

        // BODY
        $components[] = [
            'type' => 'BODY',
            'text' => $bodyText,
        ];

        // FOOTER
        if (!empty($footerText)) {
            $components[] = [
                'type' => 'FOOTER',
                'text' => $footerText,
            ];
        }

        // BUTTONS (opcional)
        $buttons = $data['buttons'] ?? [];
        if (!empty($buttons)) {
            $btnPayload = [];
            foreach ($buttons as $b) {
                $type = $b['type'];
                $text = $b['text'];

                if ($type === 'URL') {
                    $url = trim((string)($b['url'] ?? ''));
                    if ($url === '') return back()->with('error', 'Botón URL requiere el campo url.');
                    $btnPayload[] = ['type' => 'URL', 'text' => $text, 'url' => $url];
                } else {
                    $btnPayload[] = ['type' => 'QUICK_REPLY', 'text' => $text];
                }
            }

            $components[] = [
                'type' => 'BUTTONS',
                'buttons' => $btnPayload,
            ];
        }

        // 3) Payload final para crear template
        $payload = [
            'name'     => $name,
            'language' => $language,
            'category' => $category,
            'components' => $components,
        ];

        Log::info('META CREATE TEMPLATE REQUEST', ['wabaId'=>$wabaId, 'payload'=>$payload]);

        // 4) POST a Meta
        $res = Http::withToken($token)->acceptJson()->post("https://graph.facebook.com/v20.0/{$wabaId}/message_templates", $payload);
        $json = $res->json();

        Log::info('META CREATE TEMPLATE RESPONSE', ['status'=>$res->status(), 'body'=>$json]);

        if (!$res->successful()) {
            $msg = $json['error']['message'] ?? 'No se pudo crear la plantilla en Meta.';
            return back()->withInput()->with('error', $msg);
        }

        return redirect()->route('plantillas.index')->with('success', 'Plantilla creada y enviada a aprobación en Meta.');
    }

    /* ======================
     * Helpers
     * ====================== */

    private function normalizeTemplateName(string $name): string
    {
        $name = Str::lower($name);
        $name = preg_replace('/[^a-z0-9_]/', '_', $name);
        $name = preg_replace('/_+/', '_', $name);
        $name = trim($name, '_');
        return Str::limit($name, 512, '');
    }

    private function uploadMediaToMeta(string $accessToken, string $phoneNumberId, $file): array
    {
        try {
            $url = "https://graph.facebook.com/v20.0/{$phoneNumberId}/media";

            $res = Http::withToken($accessToken)
                ->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
                ->acceptJson()
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                ]);

            $json = $res->json();

            if (!$res->successful()) {
                Log::warning('META MEDIA UPLOAD FAILED', ['status'=>$res->status(), 'body'=>$json]);
                return [
                    'ok' => false,
                    'message' => $json['error']['message'] ?? 'Falló la subida de media a Meta.',
                ];
            }

            $id = $json['id'] ?? null;
            if (!$id) return ['ok'=>false, 'message'=>'Meta no devolvió id al subir media.'];

            return ['ok'=>true, 'id'=>$id];
        } catch (\Throwable $e) {
            Log::error('META MEDIA UPLOAD EXCEPTION', ['message'=>$e->getMessage()]);
            return ['ok'=>false, 'message'=>'Excepción subiendo media a Meta: '.$e->getMessage()];
        }
    }
}
