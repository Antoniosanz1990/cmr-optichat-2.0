<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WhatsAppWebhookController;

Route::get('/webhook/whatsapp', [WhatsAppWebhookController::class, 'verify']);
Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'handle']);
Route::get('/api/meta/templates/approved', [EnvioMasivoController::class, 'approvedTemplates'])
    ->name('api.meta.templates.approved')
    ->middleware(['web','auth']);