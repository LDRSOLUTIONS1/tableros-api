<?php

namespace App\Contracts;

interface MultiSheetExcelSourceImporter extends ExcelSourceImporter
{
    /**
     * Mapa de nombre de hoja => arreglo de encabezados para generar el layout multi-hoja.
     *
     * @return array<string, list<string>>
     */
    public function templateSheets(): array;
}
