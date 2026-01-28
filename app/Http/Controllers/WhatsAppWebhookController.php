<?php

namespace App\Http\Controllers;

use App\Models\Contacto;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Optica;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    /**
     * Verificación del webhook (GET)
     */
    public function verify(Request $request)
    {
        // Meta puede enviar hub.mode o hub_mode / hub.verify_token / hub_verify_token
        $mode      = $request->query('hub_mode', $request->query('hub.mode'));
        $token     = $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = $request->query('hub_challenge', $request->query('hub.challenge'));

        $expectedToken = config('services.whatsapp.verify_token', env('WA_VERIFY_TOKEN', 'optichat-dev-token'));

        Log::info('WA WEBHOOK VERIFY ATTEMPT', [
            'full_query' => $request->query(),
            'mode'       => $mode,
            'token'      => $token,
            'expected'   => $expectedToken,
            'full_url'   => $request->fullUrl(),
        ]);

        if ($mode === 'subscribe' && $token === $expectedToken) {
            Log::info('WA WEBHOOK VERIFIED OK', [
                'challenge' => $challenge,
            ]);

            return response($challenge, 200);
        }

        Log::warning('WA WEBHOOK VERIFY FAILED', [
            'mode'     => $mode,
            'token'    => $token,
            'expected' => $expectedToken,
        ]);

        return response('Forbidden', 403);
    }

    /**
     * POST: Manejo de eventos entrantes desde Meta
     */
    public function handle(Request $request)
    {
        $payload = $request->all();
        Log::info('WA WEBHOOK RECEIVED', $payload);

        if (!isset($payload['entry'])) {
            Log::warning('WA WEBHOOK SIN entry', ['payload' => $payload]);

            return response()->json(['status' => 'NO_ENTRY'], 200);
        }

        foreach ($payload['entry'] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];

                // 1) MENSAJES ENTRANTES (cuando alguien escribe al número de WhatsApp)
                if (!empty($value['messages'])) {
                    foreach ($value['messages'] as $message) {
                        try {
                            $this->handleInboundMessage($value, $message);
                        } catch (\Throwable $e) {
                            Log::error('Error en handleInboundMessage', [
                                'exception' => $e->getMessage(),
                                'trace'     => $e->getTraceAsString(),
                                'value'     => $value,
                                'message'   => $message,
                            ]);
                        }
                    }
                }

                // 2) ESTADOS DE MENSAJES (sent, delivered, read, failed…)
                if (!empty($value['statuses'])) {
                    foreach ($value['statuses'] as $status) {
                        try {
                            $this->handleMessageStatus($status);
                        } catch (\Throwable $e) {
                            Log::error('Error en handleMessageStatus', [
                                'exception' => $e->getMessage(),
                                'trace'     => $e->getTraceAsString(),
                                'status'    => $status,
                            ]);
                        }
                    }
                }
            }
        }

        return response()->json(['status' => 'EVENT_RECEIVED'], 200);
    }

    /**
     * Procesar mensaje ENTRANTE y guardarlo en la BD
     */
    protected function handleInboundMessage(array $value, array $message): void
    {
        $phoneNumberId = $value['metadata']['phone_number_id'] ?? null;

        Log::info('HANDLE INBOUND MESSAGE - METADATA', [
            'metadata'        => $value['metadata'] ?? null,
            'phone_number_id' => $phoneNumberId,
        ]);

        if (!$phoneNumberId) {
            Log::warning('INBOUND SIN phone_number_id');
            return;
        }

        // Buscar la óptica según el phone_number_id configurado
        $optica = Optica::where('whatsapp_phone_number_id', $phoneNumberId)->first();

        if (!$optica) {
            Log::warning('Optica no encontrada para phone_number_id', [
                'phone_number_id' => $phoneNumberId,
            ]);
            return;
        }

        $from = $message['from'] ?? null; // "5731..."
        if (!$from) {
            Log::warning('INBOUND MESSAGE SIN from', ['message' => $message]);
            return;
        }

        $telefonoE164  = '+' . $from;
        $nombrePerfil  = $message['profile']['name'] ?? 'Sin nombre';
        $waId          = $message['id'] ?? null;
        $type          = $message['type'] ?? 'text';
        $timestampText = $message['timestamp'] ?? null;

        // Timestamp de WhatsApp como datetime
        $timestampWa = $timestampText
            ? Carbon::createFromTimestamp($timestampText)
            : now();

        // Texto del mensaje según el tipo
        if ($type === 'text') {
            $content = $message['text']['body'] ?? '[Texto vacío]';
        } elseif ($type === 'image') {
            $content = '[Imagen recibida]';
        } elseif ($type === 'audio') {
            $content = '[Audio recibido]';
        } else {
            $content = '[' . $type . ' recibido]';
        }

        // 1. Contacto
        $contacto = Contacto::firstOrCreate(
            [
                'optica_id'     => $optica->id,
                'telefono_e164' => $telefonoE164,
            ],
            [
                'nombre'   => $nombrePerfil,
                'apellido' => '',
                'email'    => null,
            ]
        );

        // 2. Conversación (reusar abierta o crear una nueva)
        $conversacion = Conversacion::where('optica_id', $optica->id)
            ->where('contacto_id', $contacto->id)
            ->whereIn('estado', ['open', 'pending'])
            ->first();

        if (!$conversacion) {
            $conversacion = Conversacion::create([
                'optica_id'         => $optica->id,
                'contacto_id'       => $contacto->id,
                'canal'             => 'whatsapp',
                'estado'            => 'open',
                'asignado_a'        => null,
                'ultimo_mensaje_at' => now(),
            ]);
        }

        // 3. Guardar mensaje
        $mensaje = Mensaje::create([
            'optica_id'       => $optica->id,
            'conversacion_id' => $conversacion->id,
            'contacto_id'     => $contacto->id,
            'wa_message_id'   => $waId,
            'direction'       => 'inbound',
            'type'            => $type,
            'body_text'       => $content,
            'payload'         => json_encode($message),
            'status'          => 'received',
            'error_code'      => null,
            'error_message'   => null,
            'timestamp_wa'    => $timestampWa,
        ]);

        // 4. Actualizar último mensaje de la conversación
        $conversacion->update([
            'ultimo_mensaje_at' => now(),
        ]);

        Log::info('INBOUND MESSAGE STORED OK', [
            'optica_id'       => $optica->id,
            'conversacion_id' => $conversacion->id,
            'contacto_id'     => $contacto->id,
            'mensaje_id'      => $mensaje->id,
            'wa_message_id'   => $waId,
        ]);
    }

    /**
     * Procesar estados de mensajes (delivered, read, failed, etc.)
     */
    protected function handleMessageStatus(array $status): void
    {
        $waId       = $status['id'] ?? null;
        $statusName = $status['status'] ?? null;

        if (!$waId || !$statusName) {
            Log::warning('STATUS SIN id o status', [
                'status_raw' => $status,
            ]);
            return;
        }

        $mensaje = Mensaje::where('wa_message_id', $waId)->first();

        if (!$mensaje) {
            Log::warning('STATUS para mensaje no encontrado', [
                'wa_message_id' => $waId,
                'status'        => $statusName,
            ]);
            return;
        }

        $mensaje->update([
            'status'        => $statusName,
            'error_message' => $statusName === 'failed'
                ? json_encode($status)
                : $mensaje->error_message,
        ]);

        Log::info('MESSAGE STATUS UPDATED', [
            'wa_message_id' => $waId,
            'status'        => $statusName,
        ]);
    }
}
