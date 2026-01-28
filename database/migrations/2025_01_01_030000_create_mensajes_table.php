<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('mensajes', function (Blueprint $table) {
      $table->id();

      $table->unsignedBigInteger('optica_id')->index();
      $table->unsignedBigInteger('conversacion_id')->index();
      $table->unsignedBigInteger('contacto_id')->index();

      $table->string('wa_message_id', 120)->nullable();
      $table->enum('direction', ['inbound','outbound']);
      $table->enum('type', ['text','template','image','document','audio','interactive'])->default('text');

      $table->text('body_text')->nullable();
      $table->json('payload')->nullable();

      $table->enum('status', ['queued','sent','delivered','read','failed'])->default('queued');
      $table->string('error_code', 80)->nullable();
      $table->string('error_message', 255)->nullable();

      $table->dateTime('timestamp_wa')->nullable();
      $table->timestamps();
      $table->softDeletes();

      $table->foreign('optica_id')->references('id')->on('opticas')->cascadeOnDelete();
      $table->foreign('conversacion_id')->references('id')->on('conversaciones')->cascadeOnDelete();
      $table->foreign('contacto_id')->references('id')->on('contactos')->cascadeOnDelete();

      $table->index(['optica_id','conversacion_id','created_at'], 'idx_msg_conv_time');
      $table->unique(['optica_id','wa_message_id'], 'uq_wa_msg');
    });
  }

  public function down(): void {
    Schema::dropIfExists('mensajes');
  }
};
