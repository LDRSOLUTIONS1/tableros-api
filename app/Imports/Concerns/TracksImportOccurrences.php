<?php

namespace App\Imports\Concerns;

trait TracksImportOccurrences
{
    private bool $chunking = false;

    /**
     * @var array<string, int>
     */
    private array $trackedOccurrences = [];

    public function setChunking(bool $chunking): void
    {
        $this->chunking = $chunking;
        $this->trackedOccurrences = [];
    }

    private function resetOccurrencesIfNotChunking(): void
    {
        if (! $this->chunking) {
            $this->trackedOccurrences = [];
        }
    }

    private function nextOccurrence(string $baseKey): int
    {
        $this->trackedOccurrences[$baseKey] = ($this->trackedOccurrences[$baseKey] ?? 0) + 1;

        return $this->trackedOccurrences[$baseKey];
    }
}
