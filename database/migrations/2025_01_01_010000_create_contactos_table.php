<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('contactos', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('optica_id')->index();

      $table->string('nombre', 120);
      $table->string('apellido', 120)->nullable();
      $table->string('telefono_e164', 20);
      $table->string('email', 160)->nullable();

      $table->enum('origen', ['manual','import','webform','whatsapp'])->default('manual');
      $table->json('tags')->nullable();

      $table->timestamps();
      $table->softDeletes();

      $table->foreign('optica_id')->references('id')->on('opticas')->cascadeOnDelete();

      $table->unique(['optica_id','telefono_e164'], 'uq_contactos_tel');
      $table->index(['optica_id','nombre','apellido'], 'idx_contactos_busqueda');
    });
  }

  public function down(): void {
    Schema::dropIfExists('contactos');
  }
};
