<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Se lanza cuando una cita no puede transicionar al estado solicitado
 * (máquina de estados de la cita, SPECS §7).
 */
class TransicionCitaInvalidaException extends RuntimeException
{
}
