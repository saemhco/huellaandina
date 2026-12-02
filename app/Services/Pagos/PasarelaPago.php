<?php

namespace App\Services\Pagos;

use App\Models\Pago;
use App\Services\Integraciones\ResultadoIntegracion;

/**
 * Contrato de la pasarela de pago.
 * Para cambiar de Culqi a otro proveedor se reemplaza el binding,
 * no el controlador.
 */
interface PasarelaPago
{
    public function cobrar(Pago $pago, ?string $token): ResultadoIntegracion;
}
