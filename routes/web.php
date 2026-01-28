<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\OpticaController;
use App\Http\Controllers\ContactoController;
use App\Http\Controllers\ConversacionController;
use App\Http\Controllers\MensajeController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\EnvioMasivoController;

// Si existe este controlador, descomenta e importa:
// use App\Http\Controllers\BulkTemplateController;

// ======================================================================
// RUTAS DE AUTENTICACIÓN (PÚBLICAS)
// ======================================================================
Route::get('login', [LoginController::class, 'showLoginForm'])
    ->name('login')
    ->middleware('guest');

Route::post('login', [LoginController::class, 'login'])
    ->name('login.post')
    ->middleware('guest');

Route::post('logout', [LoginController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');


// ======================================================================
// RUTAS PROTEGIDAS POR AUTH
// ======================================================================
Route::middleware(['auth'])->group(function () {

    Route::get('/', fn () => redirect()->route('conversaciones.index'));

    // Ópticas
    Route::resource('opticas', OpticaController::class);

    // Contactos
    Route::resource('contactos', ContactoController::class)
        ->except(['show', 'destroy']);

    // Conversaciones
    Route::get('conversaciones', [ConversacionController::class, 'index'])
        ->name('conversaciones.index');

    Route::get('conversaciones/{conversacion}', [ConversacionController::class, 'show'])
        ->name('conversaciones.show');

    Route::get('conversaciones/feed', [ConversacionController::class, 'feed'])
        ->name('conversaciones.feed');

    Route::get('conversaciones/{conversacion}/mensajes-feed', [ConversacionController::class, 'mensajesFeed'])
        ->name('conversaciones.mensajesFeed');

    Route::post('conversaciones/{conversacion}/estado', [ConversacionController::class, 'updateEstado'])
        ->name('conversaciones.updateEstado');

    // Mensajes (texto)
    Route::post('conversaciones/{conversacion}/mensajes', [MensajeController::class, 'store'])
        ->name('mensajes.store');

    // (Opcional) polling JSON mensajes
    Route::get('conversaciones/{conversacion}/mensajes', function (\App\Models\Conversacion $conversacion) {
        $mensajes = \App\Models\Mensaje::where('conversacion_id', $conversacion->id)
            ->orderBy('created_at', 'asc')
            ->get([
                'id',
                'direction',
                'type',
                'body_text',
                'status',
                'timestamp_wa',
                'created_at',
            ]);

        return response()->json([
            'conversacion_id' => $conversacion->id,
            'mensajes' => $mensajes,
        ]);
    })->name('mensajes.index');

    // Templates desde MensajeController (chat 1 a 1)
    Route::post('conversaciones/{conversacion}/template', [MensajeController::class, 'sendTemplate'])
        ->name('mensajes.sendTemplate');

    Route::get('conversaciones/{conversacion}/templates-approved', [MensajeController::class, 'templatesApproved'])
        ->name('mensajes.templatesApproved');

    // Si todavía usas el sendTemplate viejo de ConversacionController, déjalo.
    // Si ya migraste, recomiendo eliminarlo para evitar doble lógica.
    Route::post('conversaciones/{conversacion}/send-template', [ConversacionController::class, 'sendTemplate'])
        ->name('conversaciones.sendTemplate');

    // Plantillas (módulo crear plantilla)
    Route::get('plantillas', [TemplateController::class, 'index'])->name('plantillas.index');
    Route::get('plantillas/crear', [TemplateController::class, 'create'])->name('plantillas.create');
    Route::post('plantillas/crear', [TemplateController::class, 'store'])->name('plantillas.store');

    // Masivo (si lo usas)
    // Route::post('campaigns/templates/send-bulk', [BulkTemplateController::class, 'send'])
    //     ->name('campaigns.templates.sendBulk');
   

    Route::middleware(['web','auth'])->group(function () {
    Route::get('/envios-masivos', [EnvioMasivoController::class, 'index'])->name('envios.index');
    Route::get('/envios-masivos/crear', [EnvioMasivoController::class, 'create'])->name('envios.create');
    Route::post('/envios-masivos', [EnvioMasivoController::class, 'store'])->name('envios.store');
    Route::get('/envios-masivos/{envio}', [EnvioMasivoController::class, 'show'])->name('envios.show');


Route::middleware(['web','auth'])->group(function () {
    Route::get('/envios-masivos/templates-aprobadas', [EnvioMasivoController::class, 'templatesAprobadas'])
        ->name('envios.templates.aprobadas');
});
    });
});

