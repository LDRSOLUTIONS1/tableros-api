<?php

namespace App\Contracts;

/**
 * Contrato opcional para importadores que necesitan normalizar sus
 * encabezados de Excel de forma distinta al slug por defecto
 * (por ejemplo, cuando varios encabezados colisionan al quitar símbolos).
 */
interface FormatsExcelHeadings
{
    /**
     * Convierte un encabezado del Excel en la clave usada por el importador.
     */
    public function formatHeading(mixed $value, int|string|null $key): mixed;
}
