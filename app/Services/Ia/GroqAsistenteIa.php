<?php

namespace App\Services\Ia;

use App\Models\Mascota;
use App\Services\Integraciones\ResultadoIntegracion;

/**
 * Asistente de triaje sobre la API HTTP de Groq (compatible con OpenAI).
 * Stub: no sale ninguna petición. Sirve para orientar a recepción, no reemplaza al veterinario.
 */
class GroqAsistenteIa implements AsistenteIa
{
    public function consultar(string $sintomas, ?Mascota $mascota): ResultadoIntegracion
    {
        $contexto = $mascota === null
            ? 'Mascota no indicada.'
            : sprintf('%s, especie %s, raza %s.', $mascota->nombre, $mascota->especie->value, $mascota->raza ?? 'no registrada');

        // TODO(Groq): conectar la API HTTP. No descomentes esto sin GROQ_API_KEY.
        //
        // 1. Crea una clave en https://console.groq.com y ponla en .env:
        //      GROQ_API_KEY=gsk_...
        //      GROQ_BASE_URL=https://api.groq.com/openai/v1
        //      GROQ_MODEL=llama-3.3-70b-versatile
        // 2. Descomenta la llamada y guarda el texto en consultas_ia.respuesta.
        // 3. El prompt debe dejar claro que es orientación de triaje y no un diagnóstico.
        //
        // $response = \Illuminate\Support\Facades\Http::withToken(config('services.groq.key'))
        //     ->timeout(30)
        //     ->post(rtrim((string) config('services.groq.base_url'), '/').'/chat/completions', [
        //         'model' => config('services.groq.model'),
        //         'messages' => [
        //             [
        //                 'role' => 'system',
        //                 'content' => 'Eres el asistente de triaje de la clínica HuellaAndina. Orientas a recepción en español, sin diagnosticar ni recetar. Si hay urgencia, recomienda venir a sede.',
        //             ],
        //             [
        //                 'role' => 'user',
        //                 'content' => $contexto."\nSíntomas: ".$sintomas,
        //             ],
        //         ],
        //     ]);

        return ResultadoIntegracion::pendiente(
            'groq',
            'El asistente Groq está pendiente de integrar. Completa el TODO en app/Services/Ia/GroqAsistenteIa.php.',
            [
                'archivo' => 'app/Services/Ia/GroqAsistenteIa.php',
                'configuracion' => '.env (GROQ_API_KEY, GROQ_BASE_URL, GROQ_MODEL)',
                'contexto' => $contexto,
            ],
        );
    }
}
