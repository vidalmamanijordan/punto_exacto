<?php

namespace App\Imports\Support;

use App\Models\Support\DirectoryImport;
use App\Services\Support\Directory\DirectoryImportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StudentDirectoryImport implements ToCollection, WithHeadingRow, WithChunkReading
{
    private int $processed = 0;

    public function __construct(
        private DirectoryImportService $service,
        private DirectoryImport $log
    ) {}

    public function collection(Collection $rows): void
    {
        // La fila 1 del Excel son los encabezados, los datos empiezan en la 2.
        $this->service->processStudentRows(
            $rows,
            $this->log,
            $this->processed + 2,
            $this->processed === 0
        );

        $this->processed += $rows->count();
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
