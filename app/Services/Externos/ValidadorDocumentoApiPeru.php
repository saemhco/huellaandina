<?php

namespace App\Services\Externos;

use App\Services\Integraciones\ResultadoIntegracion;

/**
 * Ejemplo concreto del patrón genérico: consulta de DNI peruano vía ApiPeru
 * (https://apiperu.dev). Recepción lo usaría para contrastar el documento del
 * tutor antes de abrir ficha. No llama a la API.
 */
class ValidadorDocumentoApiPeru implements ServicioExterno
{
    public function proveedor(): string
    {
        return 'apiperu';
    }

    public function ejecutar(array $payload): ResultadoIntegracion
    {
        // TODO(ApiPeru): conectar la consulta de DNI. No descomentes esto sin token.
        //
        // 1. Pide un token en https://apiperu.dev y agrégalo al .env:
        //      APIPERU_TOKEN=
        //      APIPERU_BASE_URL=https://apiperu.dev/api
        // 2. Descomenta la llamada. Si el DNI existe, guarda el nombre devuelto
        //    en verificaciones_documento.resultado y cambia el estado.
        //
        // $numero = (string) ($payload['numero'] ?? '');
        // $response = \Illuminate\Support\Facades\Http::withToken(config('services.apiperu.token'))
        //     ->get(rtrim((string) config('services.apiperu.base_url'), '/').'/dni/'.$numero);

        return ResultadoIntegracion::pendiente(
            $this->proveedor(),
            'La consulta de DNI (ApiPeru) está pendiente de integrar. Completa el TODO en app/Services/Externos/ValidadorDocumentoApiPeru.php.',
            [
                'archivo' => 'app/Services/Externos/ValidadorDocumentoApiPeru.php',
                'configuracion' => '.env (APIPERU_TOKEN, APIPERU_BASE_URL)',
                'numero' => $payload['numero'] ?? null,
            ],
        );
    }
}
