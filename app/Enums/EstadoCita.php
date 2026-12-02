<?php

namespace App\Enums;

enum EstadoCita: string
{
    case Pendiente = 'pendiente';
    case Confirmada = 'confirmada';
    case Atendida = 'atendida';
    case Cancelada = 'cancelada';
}
