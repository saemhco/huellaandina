<?php

namespace App\Services\Correo;

use App\Models\CorreoSalida;
use App\Services\Integraciones\ResultadoIntegracion;

/**
 * Contrato del correo transaccional de la clínica (recordatorios de cita).
 * El controlador depende de esta interfaz, no de SMTP ni de ningún proveedor.
 */
interface CorreoTransaccional
{
    public function enviar(CorreoSalida $correo): ResultadoIntegracion;
}
