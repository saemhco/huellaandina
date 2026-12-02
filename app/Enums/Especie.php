<?php

namespace App\Enums;

enum Especie: string
{
    case Perro = 'perro';
    case Gato = 'gato';
    case Ave = 'ave';
    case Conejo = 'conejo';
    case Otro = 'otro';
}
