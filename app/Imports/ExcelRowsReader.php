<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithGroupedHeadingRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Events\BeforeSheet;

class ExcelRowsReader implements ToCollection, WithEvents, WithGroupedHeadingRow, WithHeadingRow
{
    public Collection $rows;

    private string $currentSheetTitle = '';

    public function __construct(
        private bool $readAllSheets = false
    ) {
        $this->rows = collect();
    }

    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event): void {
                $this->currentSheetTitle = $event->getSheet()->getDelegate()->getTitle();
            },
        ];
    }

    public function collection(Collection $rows): void
    {
        if (! $this->readAllSheets && ! $this->rows->isEmpty()) {
            return;
        }

        $sheetTitle = $this->currentSheetTitle;
        $normalizedRows = $rows->map(fn ($row) => $this->normalizeRow($row, $sheetTitle));

        if (! $this->readAllSheets) {
            $this->rows = $normalizedRows;

            return;
        }

        $nonEmpty = $normalizedRows->filter(function ($row) {
            foreach (collect($row)->except(['_sheet']) as $value) {
                if ($value !== null && trim((string) $value) !== '') {
                    return true;
                }
            }

            return false;
        })->values();

        if ($nonEmpty->isNotEmpty()) {
            $this->rows = $this->rows->concat($nonEmpty)->values();
        }
    }

    private function normalizeRow(mixed $row, string $sheetTitle): Collection
    {
        $items = collect($row)->toArray();
        $hasGrouped = false;

        foreach ($items as $value) {
            if (is_array($value)) {
                $hasGrouped = true;
                break;
            }
        }

        if (! $hasGrouped) {
            if ($this->readAllSheets) {
                $items['_sheet'] = $sheetTitle;
            }

            return collect($items);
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

        if ($this->readAllSheets) {
            $expanded['_sheet'] = $sheetTitle;
        }

        return collect($expanded);
    }
}
