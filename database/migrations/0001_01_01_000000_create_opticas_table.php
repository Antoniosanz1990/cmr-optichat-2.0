<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('opticas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('whatsapp_phone_number_id')->nullable();
            $table->string('whatsapp_token')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('opticas');
    }
};
