<?php

namespace App\Services\Contratistas;

use RuntimeException;

/** El contratista no está al corriente: lleva la lista de motivos para que la pantalla pida autorización. */
class CumplimientoPendiente extends RuntimeException
{
    public function __construct(public array $bloqueos)
    {
        parent::__construct('El contratista no está al corriente en su cumplimiento: ' . implode('; ', $bloqueos)
            . '. Un administrador puede autorizar el pago indicando el motivo.');
    }
}
