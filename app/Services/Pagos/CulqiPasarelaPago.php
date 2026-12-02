<?php

namespace App\Services\Pagos;

use App\Models\Pago;
use App\Services\Integraciones\ResultadoIntegracion;

/**
 * Pasarela local de Perú: Culqi (https://culqi.com).
 * Stub sin llamada HTTP. Los cobros de consulta (S/ 70) y emergencia (S/ 140)
 * se registran en la tabla pagos y se quedan en pendiente_integracion.
 */
class CulqiPasarelaPago implements PasarelaPago
{
    public function cobrar(Pago $pago, ?string $token): ResultadoIntegracion
    {
        $pago->loadMissing('tutor');

        // TODO(Culqi): conectar la API. No descomentes esto hasta tener la llave secreta.
        //
        // 1. En el panel de Culqi (modo test) copia las llaves al .env:
        //      CULQI_PUBLIC_KEY=pk_test_...
        //      CULQI_SECRET_KEY=sk_test_...
        //      CULQI_BASE_URL=https://api.culqi.com/v2
        //    La llave pública la usa el frontend para tokenizar la tarjeta.
        //    A esta API solo llega el token (source_id), nunca el PAN.
        // 2. Culqi cobra en céntimos de sol: (int) round($pago->monto * 100).
        // 3. Si la respuesta trae id, guárdalo en pagos.referencia_externa.
        //
        // $response = \Illuminate\Support\Facades\Http::withToken(config('services.culqi.secret'))
        //     ->post(rtrim((string) config('services.culqi.base_url'), '/').'/charges', [
        //         'amount' => (int) round(((float) $pago->monto) * 100),
        //         'currency_code' => $pago->moneda,
        //         'email' => $pago->tutor?->email,
        //         'source_id' => $token,
        //         'description' => $pago->descripcion,
        //     ]);

        return ResultadoIntegracion::pendiente(
            'culqi',
            'La pasarela Culqi está pendiente de integrar. Completa el TODO en app/Services/Pagos/CulqiPasarelaPago.php.',
            [
                'archivo' => 'app/Services/Pagos/CulqiPasarelaPago.php',
                'configuracion' => '.env (CULQI_PUBLIC_KEY, CULQI_SECRET_KEY, CULQI_BASE_URL)',
                'monto' => $pago->monto,
                'moneda' => $pago->moneda,
                'token_recibido' => $token !== null && $token !== '',
            ],
        );
    }
}
