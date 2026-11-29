<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Se lanza cuando un bloque horario ya no puede reservarse
 * (sin puestos activos, bloque lleno o especialista ocupada) — RF-03 / RT-01.
 */
class SlotNoDisponibleException extends RuntimeException
{
}
