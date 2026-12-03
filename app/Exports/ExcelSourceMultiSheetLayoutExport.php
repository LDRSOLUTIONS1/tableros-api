<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ExcelSourceMultiSheetLayoutExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, list<string>>  $sheetsHeadings
     */
    public function __construct(
        private array $sheetsHeadings
    ) {}

    public function sheets(): array
    {
        $sheets = [];

        foreach ($this->sheetsHeadings as $title => $headings) {
            $sheets[] = new ExcelSourceLayoutExport($headings, (string) $title);
        }

        return $sheets;
    }
}
