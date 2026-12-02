<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mascotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->string('especie');
            $table->string('raza')->nullable();
            $table->string('sexo');
            $table->date('fecha_nacimiento')->nullable();
            $table->decimal('peso_kg', 5, 2)->nullable();
            $table->boolean('esterilizado')->default(false);
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('especie');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mascotas');
    }
};
