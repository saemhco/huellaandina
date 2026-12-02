<?php

namespace App\Services\Externos;

use App\Services\Integraciones\ResultadoIntegracion;

/**
 * PLANTILLA. Copia esta clase cuando haya que integrar otro proveedor.
 *
 * Ejemplo de copia para WhatsApp (no implementado):
 *   1. Duplica este archivo como WhatsappCloudApi.php
 *   2. Cambia proveedor() a "whatsapp"
 *   3. Completa el TODO con la llamada HTTP del proveedor
 *   4. Regístralo en App\Providers\IntegrationServiceProvider
 *      Si la operación es distinta a "ejecutar un payload", crea una interfaz nueva
 *      y haz que el controlador dependa de esa interfaz, nunca de la clase concreta.
 *
 * Esta plantilla no está enlazada en el contenedor a propósito.
 */
class PlantillaServicioExterno implements ServicioExterno
{
    public function proveedor(): string
    {
        return 'plantilla';
    }

    public function ejecutar(array $payload): ResultadoIntegracion
    {
        // TODO(plantilla): reemplaza este retorno por la llamada real.
        // Lee las credenciales desde config/services.php (que a su vez lee el .env).
        // No instancies el cliente HTTP en el controlador.
        //
        // $response = \Illuminate\Support\Facades\Http::withToken(config('services.plantilla.token'))
        //     ->post(config('services.plantilla.base_url'), $payload);
        //
        // if ($response->failed()) {
        //     return ResultadoIntegracion::pendiente($this->proveedor(), 'El proveedor respondió con error.', [
        //         'status' => $response->status(),
        //     ]);
        // }
        //
        // return new ResultadoIntegracion(true, $this->proveedor(), 'Operación aceptada por el proveedor.', $response->json());

        return ResultadoIntegracion::pendiente(
            $this->proveedor(),
            'Plantilla sin proveedor. Copia app/Services/Externos/PlantillaServicioExterno.php y completa el TODO.',
            [
                'archivo' => 'app/Services/Externos/PlantillaServicioExterno.php',
                'payload_recibido' => $payload,
            ],
        );
    }
}
