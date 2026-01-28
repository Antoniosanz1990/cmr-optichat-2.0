<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('conversaciones', function (Blueprint $table) {
      $table->id();

      $table->unsignedBigInteger('optica_id')->index();
      $table->unsignedBigInteger('contacto_id')->index();

      $table->enum('canal', ['whatsapp'])->default('whatsapp');
      $table->enum('estado', ['open','pending','closed'])->default('open');

      $table->unsignedBigInteger('asignado_a')->nullable()->index(); // usuarios.id
      $table->dateTime('ultimo_mensaje_at')->nullable();

      $table->timestamps();
      $table->softDeletes();

      $table->foreign('optica_id')->references('id')->on('opticas')->cascadeOnDelete();
      $table->foreign('contacto_id')->references('id')->on('contactos')->cascadeOnDelete();
      $table->foreign('asignado_a')->references('id')->on('usuarios')->nullOnDelete();

      $table->index(['optica_id','estado'], 'idx_conv_estado');
    });
  }

  public function down(): void {
    Schema::dropIfExists('conversaciones');
  }
};
