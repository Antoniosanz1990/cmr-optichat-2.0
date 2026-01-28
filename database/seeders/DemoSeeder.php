<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Optica;
use App\Models\Usuario;
use App\Models\Contacto;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\WaPlantilla;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // ================================================
        // 1. ÓPTICA DEMO
        // ================================================
        $optica = Optica::create([
            'nombre'                   => 'Óptica Demo',
            'whatsapp_phone_number_id' => '123456789012345',
            'whatsapp_token'           => 'TEST_TOKEN_WHATSAPP',
        ]);

        // ================================================
        // 2. USUARIOS DEMO (ADMIN + ASESOR)
        // ================================================
        $admin = Usuario::create([
            'nombre'    => 'Administrador Demo',
            'usuario'   => 'admin',
            'email'     => 'admin@demo.com',
            'password'  => Hash::make('123456'),
            'role'      => 'admin',
            'optica_id' => $optica->id,
        ]);

        $asesor = Usuario::create([
            'nombre'    => 'Asesor Comercial',
            'usuario'   => 'asesor',
            'email'     => 'asesor@demo.com',
            'password'  => Hash::make('123456'),
            'role'      => 'user',
            'optica_id' => $optica->id,
        ]);

        // ================================================
        // 3. CONTACTO DEMO
        // (Compatibles con tu controlador: nombre, apellido, telefono_e164, email)
        // ================================================
        $contacto = Contacto::create([
            'optica_id'     => $optica->id,
            'nombre'        => 'Juan',
            'apellido'      => 'Pérez',
            'telefono_e164' => '+573001112233',
            'email'         => 'juan@example.com',
        ]);

        // ================================================
        // 4. CONVERSACIÓN DEMO
        // ================================================
        $conversacion = Conversacion::create([
            'optica_id'        => $optica->id,
            'contacto_id'      => $contacto->id,
            'estado'           => 'open',       // open | pending | closed
            'ultimo_mensaje_at'=> now(),
        ]);

        // ================================================
        // 5. MENSAJES DEMO
        // (direction: inbound/outbound, type: text, status: sent)
        // ================================================
        Mensaje::create([
            'optica_id'       => $optica->id,
            'conversacion_id' => $conversacion->id,
            'contacto_id'     => $contacto->id,
            'direction'       => 'inbound',
            'type'            => 'text',
            'body_text'       => 'Hola, ¿cuánto cuestan los lentes?',
            'status'          => 'sent',   // usamos un valor seguro del enum
        ]);

        Mensaje::create([
            'optica_id'       => $optica->id,
            'conversacion_id' => $conversacion->id,
            'contacto_id'     => $contacto->id,
            'direction'       => 'outbound',
            'type'            => 'text',
            'body_text'       => 'Hola Juan, gracias por escribirnos. Los lentes inician desde $120.000.',
            'status'          => 'sent',
        ]);

        // ================================================
        // 6. PLANTILLA WHATSAPP DEMO
        // (Usando 'components' JSON según tu migración)
        // ================================================
        WaPlantilla::create([
            'optica_id' => $optica->id,
            'name'      => 'bienvenida_cliente',
            'language'  => 'es',
            'category'  => 'UTILITY',
            'status'    => 'APPROVED',

            'components' => json_encode([
                [
                    "type" => "BODY",
                    "text" => "Hola {{1}}, gracias por contactarte con nosotros. ¿En qué podemos ayudarte?"
                ],
                [
                    "type" => "FOOTER",
                    "text" => "Equipo Óptica Demo"
                ]
            ]),

            'meta_template_id' => 'tpl_demo_001',
            'quality_score'    => 'GREEN',
        ]);
    }
}
