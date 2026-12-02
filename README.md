# HuellaAndina API

API de **HuellaAndina S.A.C.**, clínica veterinaria de Lima. Proyecto académico: solo backend (Laravel 13, PHP 8.3). No hay frontend. La única pantalla es Swagger.

## Contexto de negocio

HuellaAndina atiende perros, gatos y otras mascotas en dos sedes de Lima: **Miraflores** y **San Borja**. Abrió en marzo de 2019. Hoy son unas 32 personas (veterinarios, técnicos, recepción y administración) y la ficha de papel/Excel ya no da abasto: alrededor de 1 800 tutores y 2 400 mascotas.

Hoy la operación está dispersa:

- la agenda vive en un grupo de WhatsApp de recepción;
- la ficha de cada mascota está en carpetas distintas según la sede, así que Miraflores no ve lo que se anotó en San Borja;
- la consulta general (S/ 70) y la emergencia (S/ 140) se cobran por Yape y se anotan en un cuaderno, sin conciliar.

La clínica quiere una API propia para unificar tutores, mascotas, citas y, más adelante, el correo real, el cobro con Culqi, un triaje con IA y la consulta de DNI.

### Entidades y dónde viven en el código

| Entidad de la clínica | Qué representa | Módulo técnico |
| --- | --- | --- |
| Tutor | Dueño de la mascota. Se registra solo. | `users` con rol `tutor`, Sanctum |
| Personal de clínica | Recepción y administración | `users` con rol `admin`, middleware `rol` |
| Mascota | Paciente (Luna, Mishi, Killa…) | CRUD completo. Es la plantilla |
| Cita | Turno en Miraflores o San Borja | CRUD completo, mismo patrón, con relación a la mascota |
| Recordatorio | Correo de “te esperamos mañana” | Stub SMTP, no envía |
| Cobro | Pago de la cita en soles | Stub Culqi, no cobra |
| Triaje | Orientación previa a la consulta | Stub Groq, no llama a la API |
| Documento del tutor | Contraste del DNI en recepción | Stub ApiPeru + plantilla genérica |

Vacunas e historia clínica no están hechas a propósito: se copian del módulo de mascotas.

## Qué ya funciona

- Registro, ingreso, salida, perfil y cambio de contraseña con token Bearer (Laravel Sanctum).
- Verificación de correo y restablecimiento de contraseña por el sistema de Notifications de Laravel. Con `MAIL_MAILER=log` el mensaje se escribe en `storage/logs/laravel.log`. No hace falta SMTP.
- Roles `admin` y `tutor`. El tutor solo ve sus mascotas y sus citas. El admin ve las dos sedes.
- CRUD de mascotas y de citas, con Form Request, Policy, Resource, factory y seeder.
- Respuesta JSON única: `success`, `message`, `data` (`app/Traits/ApiResponse.php`).
- Swagger en todos los endpoints.

Las rutas de integración responden **501** a propósito: guardan la fila local en estado `pendiente_integracion` y no llaman a ningún servicio externo.

## Qué falta, y en qué archivo

El controlador no se toca para cambiar de proveedor. Se completa la clase y, si hace falta, el `.env`. El enlace está en `app/Providers/IntegrationServiceProvider.php`.

### 1. Correo SMTP real

Los correos de verificación y de contraseña **ya se envían** por Notifications. En local salen en el log. Para que esos mismos correos salgan por un SMTP de verdad, en `.env`:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=smtp
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=recepcion@huellaandina.pe
MAIL_FROM_NAME=HuellaAndina
```

El módulo de negocio (recordatorio de cita) es otro flujo y sigue pendiente. Hay que completar el `TODO(SMTP)` en:

`app/Services/Correo/SmtpCorreoTransaccional.php`

Ruta: `POST /api/integraciones/correos` (solo admin). Modelo: `app/Models/CorreoSalida.php`.

### 2. Pasarela Culqi (Perú)

Completar el `TODO(Culqi)` en:

`app/Services/Pagos/CulqiPasarelaPago.php`

Variables en `.env`: `CULQI_PUBLIC_KEY`, `CULQI_SECRET_KEY`, `CULQI_BASE_URL`.

Ruta: `POST /api/integraciones/pagos`. Modelo: `app/Models/Pago.php`. El monto de la clínica va en soles; Culqi lo pide en céntimos (el comentario del TODO lo indica). A la API solo debe llegar el token de Culqi, nunca el número de tarjeta.

### 3. Asistente Groq

Completar el `TODO(Groq)` en:

`app/Services/Ia/GroqAsistenteIa.php`

Variables en `.env`: `GROQ_API_KEY`, `GROQ_BASE_URL`, `GROQ_MODEL`.

Ruta: `POST /api/integraciones/asistente`. Modelo: `app/Models/ConsultaIa.php`. La respuesta del modelo se guarda en `consultas_ia.respuesta`. Es orientación de triaje, no un diagnóstico.

### 4. Otros servicios externos

Patrón genérico, con la consulta de DNI como ejemplo:

| Pieza | Archivo |
| --- | --- |
| Contrato | `app/Services/Externos/ServicioExterno.php` |
| Plantilla para copiar (WhatsApp, SUNAT, etc.) | `app/Services/Externos/PlantillaServicioExterno.php` |
| Ejemplo (ApiPeru, DNI) | `app/Services/Externos/ValidadorDocumentoApiPeru.php` |
| Binding | `app/Providers/IntegrationServiceProvider.php` |
| Controlador, que no cambia | `app/Http/Controllers/Api/Integraciones/DocumentoController.php` |
| Modelo | `app/Models/VerificacionDocumento.php` |

Para enchufar ApiPeru, completar el `TODO(ApiPeru)` y poner `APIPERU_TOKEN` en el `.env`. Para un proveedor nuevo, copiar la plantilla, implementar `ejecutar()` y cambiar el `bind` del provider.

## Cómo levantar el proyecto

Requisitos: PHP 8.3 y Composer. No hace falta Node: `composer setup` intenta compilar un frontend que este proyecto no usa. Usa `composer install`.

```bash
composer install
cp .env.example .env   # si todavía no hay .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

- API: http://localhost:8000
- Swagger: http://localhost:8000/api/documentation
- Salud: http://localhost:8000/up

En Swagger, botón **Authorize**: pega solo el token (sin la palabra `Bearer`). El token sale de `POST /api/ingreso`.

Si “Try it out” pega a otro host, alinea `APP_URL` y `L5_SWAGGER_CONST_HOST` en el `.env` con la URL del navegador.

Pruebas:

```bash
php artisan test
```

## Usuarios de prueba

Contraseña de todos: `password`

| Correo | Rol | Estado |
| --- | --- | --- |
| `admin@huellaandina.pe` | admin (Lucía Quispe) | Correo verificado. Ve todas las fichas, confirma citas |
| `tutor@huellaandina.pe` | tutor (Andrés Salazar) | Verificado. Mascotas Luna y Mishi, con citas |
| `camila@huellaandina.pe` | tutor (Camila Ríos) | Verificado. Mascota Killa |
| `nuevo@huellaandina.pe` | tutor (Diego Paredes) | Sin verificar: mascotas y citas responden 403. El enlace de verificación quedó en `storage/logs/laravel.log` al sembrar |

## Plantilla para una entidad nueva

`MascotaController` está comentado como plantilla. Para una vacuna, por ejemplo, se copia este recorrido:

1. Migración y modelo (`app/Models/Mascota.php`).
2. Factory (`database/factories/MascotaFactory.php`).
3. Form Requests de alta y edición (`app/Http/Requests/Mascota/`).
4. Resource (`app/Http/Resources/MascotaResource.php`).
5. Policy (`app/Policies/MascotaPolicy.php`). Laravel la descubre sola si el nombre coincide.
6. Controlador (`app/Http/Controllers/Api/MascotaController.php`), usando `ok()` / `fail()`.
7. Ruta `apiResource` en `routes/api.php`, dentro del grupo `auth:sanctum` + `verificado`.
8. Atributos OpenAPI en el controlador. Con `L5_SWAGGER_GENERATE_ALWAYS=true` la documentación se regenera al abrir Swagger.

`CitaController` es el mismo patrón ya aplicado a una relación: el tutor agenda y cancela; el admin confirma (`confirmada`) o cierra (`atendida`).
