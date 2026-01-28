<?php

namespace App\Http\Controllers;

use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Services\WhatsAppCloudApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class ConversacionController extends Controller
{
    /**
     * Servicio para WhatsApp Cloud API
     * @var WhatsAppCloudApi
     */
    protected $wa;

    public function __construct(WhatsAppCloudApi $wa)
    {
        $this->wa = $wa;
    }

    /**
     * Helper: optica_id del usuario logueado
     */
    private function opticaId(): int
    {
        $id = (int) (Auth::user()->optica_id ?? 0);
        abort_if($id <= 0, 403, 'Usuario sin óptica asignada.');
        return $id;
    }

    /**
     * Helper: asegura que la conversación pertenece a la óptica logueada
     */
    private function assertOwnConversation(Conversacion $conversacion): void
    {
        $opticaId = $this->opticaId();
        abort_if((int)$conversacion->optica_id !== $opticaId, 403, 'Acceso no autorizado.');
    }

    /**
     * Feed de conversaciones (lista izquierda) - SOLO óptica logueada
     * GET /conversaciones/feed?since=ISO
     */
    public function feed(Request $request)
    {
        $opticaId = $this->opticaId();
        $since = $request->query('since'); // ISO datetime opcional

        $q = Conversacion::with(['contacto'])
            ->where('optica_id', $opticaId)
            ->orderByDesc('ultimo_mensaje_at')
            ->orderByDesc('id');

        if ($since) {
            $q->where(function ($w) use ($since) {
                $w->where('ultimo_mensaje_at', '>', $since)
                  ->orWhere('created_at', '>', $since)
                  ->orWhere('updated_at', '>', $since);
            });
        }

        $items = $q->limit(200)->get()->map(function ($c) {
            return [
                'id' => $c->id,
                'estado' => $c->estado,
                'canal' => $c->canal,
                'ultimo_mensaje_at' => optional($c->ultimo_mensaje_at)->toISOString(),
                'updated_at' => optional($c->updated_at)->toISOString(),
                'contacto' => [
                    'id' => $c->contacto?->id,
                    'nombre' => $c->contacto?->nombre ?? 'Sin nombre',
                    'telefono' => $c->contacto?->telefono_e164 ?? null,
                ],

                // Si luego agregas unread real, lo puedes retornar aquí:
                // 'unread_count' => (int) ($c->unread_count ?? 0),
            ];
        });

        return response()->json([
            'server_time' => now()->toISOString(),
            'items' => $items,
        ]);
    }

    /**
     * Feed de mensajes de una conversación - SOLO óptica logueada
     * GET /conversaciones/{conversacion}/mensajes-feed
     */
    public function mensajesFeed(Request $request, Conversacion $conversacion)
    {
        $this->assertOwnConversation($conversacion);

        $afterId = $request->query('after_id'); // opcional
        $afterTs = $request->query('after_ts'); // ISO datetime opcional

        $q = Mensaje::where('conversacion_id', $conversacion->id)
            ->where('optica_id', $conversacion->optica_id) // seguridad extra
            ->orderBy('id', 'asc');

        if ($afterId) {
            $q->where('id', '>', (int)$afterId);
        } elseif ($afterTs) {
            $q->where('created_at', '>', $afterTs);
        }

        $mensajes = $q->limit(200)->get()->map(function ($m) {
            return [
                'id' => $m->id,
                'direction' => $m->direction,
                'type' => $m->type,
                'body_text' => $m->body_text,
                'status' => $m->status,
                'created_at' => optional($m->created_at)->toISOString(),
            ];
        });

        return response()->json([
            'server_time' => now()->toISOString(),
            'mensajes' => $mensajes,
        ]);
    }

    /**
     * Listado de conversaciones (Inbox) - SOLO óptica logueada
     * GET /conversaciones
     */
    public function index()
    {
        $opticaId = $this->opticaId();

        Log::info('ConversacionController@index HIT', [
            'user_id' => auth()->id(),
            'optica_id' => $opticaId,
        ]);

        $conversaciones = Conversacion::with([
                'contacto',
                'mensajes' => function ($q) {
                    $q->latest()->limit(1);
                },
            ])
            ->where('optica_id', $opticaId)
            ->orderByDesc('ultimo_mensaje_at')
            ->orderByDesc('id')
            ->get();

        Log::info('ConversacionController@index DATA', [
            'conversaciones_count' => $conversaciones->count(),
        ]);

        return view('conversaciones.index', compact('conversaciones'));
    }

    /**
     * Ver una conversación - SOLO óptica logueada
     * GET /conversaciones/{conversacion}
     */
    public function show(Conversacion $conversacion)
    {
        $this->assertOwnConversation($conversacion);

        $conversacion->load('contacto');

        $mensajes = Mensaje::where('conversacion_id', $conversacion->id)
            ->where('optica_id', $conversacion->optica_id) // seguridad extra
            ->orderBy('created_at', 'asc')
            ->get();

        Log::info('MOSTRANDO CONVERSACION', [
            'conversacion_id' => $conversacion->id,
            'optica_id' => $conversacion->optica_id,
            'mensajes_count'  => $mensajes->count(),
        ]);

        return view('conversaciones.show', compact('conversacion', 'mensajes'));
    }

    /**
     * Enviar mensaje de texto - SOLO óptica logueada
     * POST /conversaciones/{conversacion}/send-text
     */
    public function sendText(Request $request, Conversacion $conversacion)
    {
        $this->assertOwnConversation($conversacion);

        $data = $request->validate([
            'mensaje' => 'required|string|max:4096',
        ]);

        $opticaId = $conversacion->optica_id;
        $contacto = $conversacion->contacto;

        if (!$contacto || !$contacto->telefono_e164) {
            Log::warning('sendText sin telefono_e164', [
                'conversacion_id' => $conversacion->id,
            ]);
            return back()->with('error', 'El contacto no tiene teléfono configurado.');
        }

        $toE164 = $contacto->telefono_e164;
        $texto  = $data['mensaje'];

        Log::info('ConversacionController@sendText SEND', [
            'conversacion_id' => $conversacion->id,
            'optica_id'       => $opticaId,
            'to'              => $toE164,
            'body'            => $texto,
        ]);

        $apiResponse = $this->wa->sendText($opticaId, $toE164, $texto);

        Log::info('WhatsAppCloudApi sendText RESPONSE', [
            'response' => $apiResponse,
        ]);

        $waMessageId = $apiResponse['messages'][0]['id'] ?? null;
        $error       = $apiResponse['error'] ?? null;

        $status     = $error ? 'failed' : 'sent';
        $errorCode  = $error['code']    ?? null;
        $errorMsg   = $error['message'] ?? null;

        $mensaje = Mensaje::create([
            'optica_id'       => $conversacion->optica_id,
            'conversacion_id' => $conversacion->id,
            'contacto_id'     => $contacto->id,
            'wa_message_id'   => $waMessageId,
            'direction'       => 'outbound',
            'type'            => 'text',
            'body_text'       => $texto,
            'payload'         => json_encode($apiResponse),
            'status'          => $status,
            'error_code'      => $errorCode,
            'error_message'   => $errorMsg,
            'timestamp_wa'    => now(),
        ]);

        $conversacion->update([
            'ultimo_mensaje_at' => $mensaje->created_at,
        ]);

        if ($status === 'failed') {
            return back()->with('error', 'Hubo un error al enviar el mensaje a WhatsApp.');
        }

        return back()->with('success', 'Mensaje enviado correctamente.');
    }

    /**
     * Actualizar estado - SOLO óptica logueada
     * POST /conversaciones/{conversacion}/estado
     */
    public function updateEstado(Request $request, Conversacion $conversacion)
    {
        $this->assertOwnConversation($conversacion);

        $data = $request->validate([
            'estado' => 'required|string|in:open,pending,closed',
        ]);

        $estadoAnterior = $conversacion->estado;

        $conversacion->estado = $data['estado'];
        $conversacion->save();

        Log::info('ConversacionController@updateEstado', [
            'conversacion_id' => $conversacion->id,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo'    => $conversacion->estado,
            'user_id'         => auth()->id(),
            'optica_id'       => $conversacion->optica_id,
        ]);

        return back()->with('success', 'Estado de la conversación actualizado.');
    }

    /**
     * Enviar plantilla - SOLO óptica logueada
     * POST /conversaciones/{conversacion}/send-template
     */
    public function sendTemplate(Request $request, Conversacion $conversacion)
    {
        $this->assertOwnConversation($conversacion);

        $data = $request->validate([
            'template_name' => 'required|string',
            'language_code' => 'required|string',
            'components'    => 'sometimes|array',
        ]);

        $opticaId = $conversacion->optica_id;
        $contacto = $conversacion->contacto;

        if (!$contacto || !$contacto->telefono_e164) {
            Log::warning('sendTemplate sin telefono_e164', [
                'conversacion_id' => $conversacion->id,
            ]);
            return back()->with('error', 'El contacto no tiene teléfono configurado.');
        }

        $toE164     = $contacto->telefono_e164;
        $name       = $data['template_name'];
        $language   = $data['language_code'];
        $components = $data['components'] ?? [];

        Log::info('ConversacionController@sendTemplate SEND', [
            'conversacion_id' => $conversacion->id,
            'optica_id'       => $opticaId,
            'to'              => $toE164,
            'template'        => $name,
            'language'        => $language,
            'components'      => $components,
        ]);

        $apiResponse = $this->wa->sendTemplate($opticaId, $toE164, $name, $language, $components);

        Log::info('WhatsAppCloudApi sendTemplate RESPONSE', [
            'response' => $apiResponse,
        ]);

        $waMessageId = $apiResponse['messages'][0]['id'] ?? null;
        $error       = $apiResponse['error'] ?? null;

        $status     = $error ? 'failed' : 'sent';
        $errorCode  = $error['code']    ?? null;
        $errorMsg   = $error['message'] ?? null;

        $mensaje = Mensaje::create([
            'optica_id'       => $conversacion->optica_id,
            'conversacion_id' => $conversacion->id,
            'contacto_id'     => $contacto->id,
            'wa_message_id'   => $waMessageId,
            'direction'       => 'outbound',
            'type'            => 'template',
            'body_text'       => "[Plantilla: {$name}]",
            'payload'         => json_encode($apiResponse),
            'status'          => $status,
            'error_code'      => $errorCode,
            'error_message'   => $errorMsg,
            'timestamp_wa'    => now(),
        ]);

        $conversacion->update([
            'ultimo_mensaje_at' => $mensaje->created_at,
        ]);

        if ($status === 'failed') {
            return back()->with('error', 'Hubo un error al enviar la plantilla a WhatsApp.');
        }

        return back()->with('success', 'Plantilla enviada correctamente.');
    }
}
