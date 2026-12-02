<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'HuellaAndina API',
    description: 'API de la clínica veterinaria HuellaAndina (Lima). Autenticación con Bearer token de Laravel Sanctum. Las respuestas usan el envelope success, message y data.'
)]
#[OA\Server(url: L5_SWAGGER_CONST_HOST, description: 'Servidor configurado en L5_SWAGGER_CONST_HOST')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum',
    description: 'Pega solo el token devuelto por /api/registro o /api/ingreso, sin la palabra Bearer.'
)]
#[OA\Tag(name: 'Autenticación', description: 'Tutores y personal de la clínica')]
#[OA\Tag(name: 'Mascotas', description: 'CRUD plantilla, listo para copiar')]
#[OA\Tag(name: 'Citas', description: 'Agenda de Miraflores y San Borja')]
#[OA\Tag(name: 'Integraciones', description: 'Módulos pendientes: SMTP, Culqi, Groq y consulta de DNI')]
class OpenApiSpec {}
