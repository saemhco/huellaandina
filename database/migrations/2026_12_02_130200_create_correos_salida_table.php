<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correos_salida', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('destinatario');
            $table->string('asunto');
            $table->text('cuerpo');
            $table->string('proveedor')->default('smtp');
            $table->string('estado')->default('pendiente_integracion');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correos_salida');
    }
};
