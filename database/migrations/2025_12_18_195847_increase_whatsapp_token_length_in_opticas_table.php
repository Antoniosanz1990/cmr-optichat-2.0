<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('opticas', function (Blueprint $table) {
            // Cambiar de VARCHAR(255) → TEXT
            $table->text('whatsapp_token')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('opticas', function (Blueprint $table) {
            // Revertir a VARCHAR (si quieres)
            $table->string('whatsapp_token', 255)->nullable()->change();
        });
    }
};
