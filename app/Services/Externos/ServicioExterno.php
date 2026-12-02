<?php

namespace App\Services\Externos;

use App\Services\Integraciones\ResultadoIntegracion;

/**
 * Contrato genérico para un servicio externo futuro
 * (WhatsApp, SUNAT, consulta de DNI, laboratorio, etc.).
 *
 * El controlador pide este contrato. Cambiar de proveedor es cambiar
 * el binding en IntegrationServiceProvider, no el controlador.
 */
interface ServicioExterno
{
    public function proveedor(): string;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function ejecutar(array $payload): ResultadoIntegracion;
}
