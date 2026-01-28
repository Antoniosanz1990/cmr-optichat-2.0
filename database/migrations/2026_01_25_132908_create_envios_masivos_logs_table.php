<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('envios_masivos_logs', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('envio_masivo_id');
            $table->string('telefono');
            $table->string('nombre')->nullable();

            $table->enum('tipo', ['TEXT', 'TEMPLATE'])->default('TEXT');

            $table->text('mensaje')->nullable();
            $table->string('template_name')->nullable();

            $table->enum('estado', ['PENDIENTE', 'ENVIADO', 'FALLIDO'])->default('PENDIENTE');
            $table->text('respuesta_api')->nullable();
            $table->text('error')->nullable();

            $table->timestamps();

            $table->index('envio_masivo_id');
            $table->index('telefono');
            $table->index('estado');

            $table->foreign('envio_masivo_id')
                ->references('id')
                ->on('envios_masivos')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('envios_masivos_logs');
    }
};
