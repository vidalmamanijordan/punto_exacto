<?php

namespace App\Services\Support\Directory;

use App\Imports\Support\StudentDirectoryImport;
use App\Models\Support\DirectoryImport;
use App\Models\Support\DirectoryPerson;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Throwable;

class DirectoryImportService
{
    private const MAX_STORED_ERRORS = 50;

    public function __construct(
        protected StudentRowMapper $mapper
    ) {}

    public function importStudents(
        string|UploadedFile $file,
        string $originalName,
        ?int $userId = null
    ): DirectoryImport {
        set_time_limit(0);

        $log = DirectoryImport::create([
            'type' => 'student',
            'file_name' => $originalName,
            'status' => 'processing',
            'imported_by' => $userId,
            'started_at' => now(),
        ]);

        try {
            Excel::import(new StudentDirectoryImport($this, $log), $file);

            $log->update([
                'status' => 'completed',
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $errors = $log->errors ?? [];
            $errors[] = ['row' => null, 'message' => $e->getMessage()];

            $log->update([
                'status' => 'failed',
                'errors' => array_slice($errors, 0, self::MAX_STORED_ERRORS),
                'error_count' => $log->error_count + 1,
                'finished_at' => now(),
            ]);
        }

        return $log->fresh();
    }

    /**
     * Procesa un bloque de filas. Lo llama la clase de importación.
     */
    public function processStudentRows(
        Collection $rows,
        DirectoryImport $log,
        int $firstRow,
        bool $checkHeaders
    ): void {
        if ($rows->isEmpty()) {
            return;
        }

        if ($checkHeaders) {
            $headers = array_keys($rows->first()->toArray());
            $missing = array_diff_key(StudentRowMapper::REQUIRED_HEADERS, array_flip($headers));

            if (! empty($missing)) {
                throw new RuntimeException(
                    'El archivo no tiene las columnas requeridas: '
                    . implode(', ', $missing)
                    . '. ¿Es el Excel de estudiantes matriculados?'
                );
            }
        }

        $valid = [];
        $errors = $log->errors ?? [];
        $errorCount = 0;
        $skipped = 0;

        foreach ($rows->values() as $index => $row) {
            $line = $firstRow + $index;
            $data = $row->toArray();

            // Fila completamente vacía: se omite sin contarla como error
            if (collect($data)->filter(fn ($v) => $v !== null && trim((string) $v) !== '')->isEmpty()) {
                $skipped++;
                continue;
            }

            try {
                $attributes = $this->mapper->map($data);
                $valid[$attributes['code']] = $attributes;
            } catch (InvalidArgumentException $e) {
                $errorCount++;

                if (count($errors) < self::MAX_STORED_ERRORS) {
                    $errors[] = ['row' => $line, 'message' => $e->getMessage()];
                }
            }
        }

        $existing = empty($valid)
            ? []
            : DirectoryPerson::query()
                ->where('type', 'student')
                ->whereIn('code', array_keys($valid))
                ->pluck('code')
                ->all();

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($valid, $existing, $log, &$created, &$updated) {
            foreach ($valid as $code => $attributes) {
                DirectoryPerson::updateOrCreate(
                    ['type' => 'student', 'code' => (string) $code],
                    $attributes + ['is_active' => true, 'last_import_id' => $log->id]
                );

                in_array((string) $code, $existing, true) ? $updated++ : $created++;
            }
        });

        $log->total_rows += $rows->count();
        $log->created_count += $created;
        $log->updated_count += $updated;
        $log->skipped_count += $skipped;
        $log->error_count += $errorCount;
        $log->errors = $errors ?: null;
        $log->save();
    }
}
