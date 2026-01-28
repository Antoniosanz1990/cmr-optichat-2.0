<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
    Schema::create('usuarios', function (Blueprint $table) {
        $table->id();
        $table->string('nombre');
        $table->string('usuario');              // sin ->unique()
        $table->string('email');                // sin ->unique()
        $table->string('password');
        $table->string('role');                 // admin, staff, superadmin...
        $table->unsignedBigInteger('optica_id')->nullable()->index();
        $table->rememberToken();
        $table->timestamps();

        $table->foreign('optica_id')->references('id')->on('opticas')->onDelete('set null');

    // Unicidad por tenant
        $table->unique(['optica_id', 'usuario']);
        $table->unique(['optica_id', 'email']);
});
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
