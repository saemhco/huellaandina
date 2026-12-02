<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cita_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('monto', 10, 2);
            $table->string('moneda', 3)->default('PEN');
            $table->string('descripcion');
            $table->string('proveedor')->default('culqi');
            $table->string('estado')->default('pendiente_integracion');
            $table->string('referencia_externa')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
