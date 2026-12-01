<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithGroupedHeadingRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ExcelRowsReader implements ToCollection, WithGroupedHeadingRow, WithHeadingRow
{
    public Collection $rows;

    public function __construct()
    {
        $this->rows = collect();
    }

    public function collection(Collection $rows): void
    {
        // Para este flujo utilizaremos la primera hoja con registros.
        if (! $this->rows->isEmpty()) {
            return;
        }

        $this->rows = $rows->map(function ($row) {
            $items = collect($row)->toArray();
            $hasGrouped = false;

            foreach ($items as $value) {
                if (is_array($value)) {
                    $hasGrouped = true;
                    break;
                }
            }

            if (! $hasGrouped) {
                return $row;
            }

            $expanded = [];

            foreach ($items as $key => $value) {
                if (! is_array($value)) {
                    $expanded[$key] = $value;

                    continue;
                }

                $values = array_values($value);
                $expanded[$key] = $values[0] ?? null;

                if (is_string($key) && $key !== '') {
                    for ($i = 1, $total = count($values); $i < $total; $i++) {
                        $suffix = $i + 1;
                        $candidateKey = "{$key}_{$suffix}";

                        while (array_key_exists($candidateKey, $expanded) || array_key_exists($candidateKey, $items)) {
                            $suffix++;
                            $candidateKey = "{$key}_{$suffix}";
                        }

                        $expanded[$candidateKey] = $values[$i];
                    }
                }
            }

            return collect($expanded);
        });
    }
}
