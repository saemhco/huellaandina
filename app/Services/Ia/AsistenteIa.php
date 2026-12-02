<?php

namespace App\Services\Ia;

use App\Models\Mascota;
use App\Services\Integraciones\ResultadoIntegracion;

/**
 * Contrato del asistente de triaje. El controlador no sabe si detrás está Groq u otro modelo.
 */
interface AsistenteIa
{
    public function consultar(string $sintomas, ?Mascota $mascota): ResultadoIntegracion;
}
