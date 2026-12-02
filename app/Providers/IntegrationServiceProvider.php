<?php

namespace App\Providers;

use App\Services\Correo\CorreoTransaccional;
use App\Services\Correo\SmtpCorreoTransaccional;
use App\Services\Externos\ServicioExterno;
use App\Services\Externos\ValidadorDocumentoApiPeru;
use App\Services\Ia\AsistenteIa;
use App\Services\Ia\GroqAsistenteIa;
use App\Services\Pagos\CulqiPasarelaPago;
use App\Services\Pagos\PasarelaPago;
use Illuminate\Support\ServiceProvider;

/**
 * Único lugar donde se elige el proveedor de cada integración.
 * Los controladores reciben la interfaz; cambiar de Culqi a otra pasarela
 * (o de Groq a otro modelo) se hace aquí.
 */
class IntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CorreoTransaccional::class, SmtpCorreoTransaccional::class);
        $this->app->bind(PasarelaPago::class, CulqiPasarelaPago::class);
        $this->app->bind(AsistenteIa::class, GroqAsistenteIa::class);

        // Ejemplo del patrón genérico. Para otro proveedor de DNI,
        // cambia ValidadorDocumentoApiPeru por tu clase (copia de PlantillaServicioExterno).
        $this->app->bind(ServicioExterno::class, ValidadorDocumentoApiPeru::class);
    }
}
