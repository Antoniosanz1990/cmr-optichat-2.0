<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('envios_masivos', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('nombre')->nullable();

            $table->enum('tipo', ['TEXT', 'TEMPLATE'])->default('TEXT');

            $table->text('texto')->nullable();
            $table->string('template_name')->nullable();
            $table->string('template_language')->nullable();

            $table->string('archivo')->nullable(); // storage/app/...

            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('enviados')->default(0);
            $table->unsignedInteger('fallidos')->default(0);

            $table->enum('estado', ['PENDIENTE', 'EN_PROCESO', 'FINALIZADO', 'ERROR'])->default('PENDIENTE');
            $table->text('error')->nullable();

            $table->timestamps();

            $table->index('user_id');
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('envios_masivos');
    }
};
