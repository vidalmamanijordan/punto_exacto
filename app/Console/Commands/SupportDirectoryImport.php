<?php

namespace App\Console\Commands;

use App\Services\Support\Directory\DirectoryImportService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('support:directory-import {file : Ruta del Excel de estudiantes matriculados}')]
#[Description('Importa estudiantes desde un Excel al directorio local')]
class SupportDirectoryImport extends Command
{
    public function handle(DirectoryImportService $service): int
    {
        $path = $this->argument('file');

        if (! is_file($path)) {
            $this->error("No se encontró el archivo: {$path}");

            return self::FAILURE;
        }

        $this->info('Importando...');

        $log = $service->importStudents($path, basename($path));

        $this->table(
            ['Estado', 'Filas', 'Nuevos', 'Actualizados', 'Omitidos', 'Con error'],
            [[
                $log->status,
                $log->total_rows,
                $log->created_count,
                $log->updated_count,
                $log->skipped_count,
                $log->error_count,
            ]]
        );

        foreach (array_slice($log->errors ?? [], 0, 10) as $error) {
            $this->warn('Fila ' . ($error['row'] ?? '-') . ': ' . $error['message']);
        }

        return $log->status === 'completed' ? self::SUCCESS : self::FAILURE;
    }
}
