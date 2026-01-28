<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('wa_plantillas', function (Blueprint $table) {
      $table->id();
      $table->unsignedBigInteger('optica_id')->index();

      $table->string('name', 120);
      $table->string('language', 20);
      $table->enum('category', ['MARKETING','UTILITY','AUTHENTICATION']);
      $table->enum('status', ['DRAFT','PENDING','APPROVED','REJECTED','PAUSED','DISABLED'])->default('DRAFT');

      $table->json('components'); // HEADER/BODY/FOOTER/BUTTONS
      $table->string('meta_template_id', 80)->nullable();
      $table->string('quality_score', 20)->nullable();

      $table->timestamps();
      $table->softDeletes();

      $table->foreign('optica_id')->references('id')->on('opticas')->cascadeOnDelete();
      $table->unique(['optica_id','name','language'], 'uq_tpl_name_lang');
      $table->index(['optica_id','status'], 'idx_tpl_status');
    });
  }

  public function down(): void {
    Schema::dropIfExists('wa_plantillas');
  }
};
