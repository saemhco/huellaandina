<?php

namespace App\Services\Integraciones;

/**
 * Resultado común de cualquier proveedor externo.
 * conectada=false significa que el stub todavía no llama al servicio real.
 */
class ResultadoIntegracion
{
    /**
     * @param  array<string, mixed>  $detalle
     */
    public function __construct(
        public readonly bool $conectada,
        public readonly string $proveedor,
        public readonly string $mensaje,
        public readonly array $detalle = [],
    ) {}

    /**
     * @param  array<string, mixed>  $detalle
     */
    public static function pendiente(string $proveedor, string $mensaje, array $detalle = []): self
    {
        return new self(false, $proveedor, $mensaje, $detalle);
    }
}
