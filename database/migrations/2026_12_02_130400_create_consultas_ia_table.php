<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultas_ia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mascota_id')->nullable()->constrained()->nullOnDelete();
            $table->text('prompt');
            $table->text('respuesta')->nullable();
            $table->string('proveedor')->default('groq');
            $table->string('estado')->default('pendiente_integracion');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultas_ia');
    }
};
