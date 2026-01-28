// database/migrations/2025_01_01_040000_create_plantillas_whatsapp_table.php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('plantillas_whatsapp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('optica_id')->constrained('opticas')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('categoria')->nullable();
            $table->string('idioma')->default('es');
            $table->string('estado')->default('pending'); // approved, rejected, etc.
            $table->string('meta_template_name')->nullable(); // nombre en Meta
            $table->json('estructura')->nullable(); // JSON con cuerpo, variables, etc.
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('plantillas_whatsapp');
    }
};
