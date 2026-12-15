<?php

namespace App\Services\Support\Directory;

use Carbon\Carbon;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class StudentRowMapper
{
    /**
     * Encabezados imprescindibles (ya "slugificados" por Laravel Excel).
     */
    public const REQUIRED_HEADERS = [
        'codigo_estudiante' => 'Código estudiante',
        'estudiante' => 'Estudiante',
    ];

    public function map(array $row): array
    {
        $code = $this->text($row['codigo_estudiante'] ?? null);
        $name = $this->text($row['estudiante'] ?? null);

        if ($code === null) {
            throw new InvalidArgumentException('Falta el código de estudiante.');
        }

        if ($name === null) {
            throw new InvalidArgumentException("El estudiante {$code} no tiene nombre.");
        }

        return [
            'type' => 'student',
            'code' => $code,
            'full_name' => mb_convert_case(mb_strtolower($name), MB_CASE_TITLE, 'UTF-8'),
            'username' => $this->lower($row['usuario'] ?? null),
            'institutional_email' => $this->email($row['correo_institucional'] ?? null),
            'document_number' => $this->document($row['documento'] ?? null),
            'phone' => $this->phone($row['celular'] ?? null),
            'birth_date' => $this->date($row['fecha_de_nacimiento'] ?? null)?->format('Y-m-d'),
            'religion' => $this->text($row['religion'] ?? null),
            'sex' => $this->sex($row['sexo'] ?? null),
            'country' => $this->text($row['pais'] ?? null),
            'contract_mode' => $this->text($row['modo_contrato'] ?? null),
            'study_mode' => $this->text($row['modalidad_estudio'] ?? null),
            'campus' => $this->text($row['sede'] ?? null),
            'faculty' => $this->text($row['unidad_academica'] ?? null),
            'program' => $this->text($row['programa_estudio'] ?? null),
            'cycle' => $this->text($row['ciclo'] ?? null),
            'group_name' => $this->text($row['grupo'] ?? null),
            'enrolled_at' => $this->date($row['fecha_de_matricula'] ?? null),
        ];
    }

    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_float($value) && floor($value) == $value) {
            $value = (int) $value;
        }

        $value = str_replace(["\u{00A0}", "\u{202F}"], ' ', (string) $value);
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return $value === '' ? null : $value;
    }

    private function lower(mixed $value): ?string
    {
        $value = $this->text($value);

        return $value === null ? null : mb_strtolower($value);
    }

    private function email(mixed $value): ?string
    {
        $value = $this->lower($value);

        return ($value !== null && filter_var($value, FILTER_VALIDATE_EMAIL)) ? $value : null;
    }

    private function document(mixed $value): ?string
    {
        $value = $this->text($value);

        if ($value === null) {
            return null;
        }

        $value = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $value) ?? '');

        return $value === '' ? null : $value;
    }

    private function phone(mixed $value): ?string
    {
        $value = $this->text($value);

        if ($value === null) {
            return null;
        }

        $value = preg_replace('/[^0-9+]/', '', $value) ?? '';

        return $value === '' ? null : $value;
    }

    /**
     * En el Excel: 1 = masculino, 2 = femenino.
     */
    private function sex(mixed $value): ?string
    {
        return match (strtoupper((string) $this->text($value))) {
            '1', 'M' => 'M',
            '2', 'F' => 'F',
            default => null,
        };
    }

    /**
     * Acepta "05/04/2008", "12/08/2026 12:05 p. m." y fechas numéricas de Excel.
     */
    private function date(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value));
            } catch (Throwable) {
                return null;
            }
        }

        $text = str_replace(["\u{00A0}", "\u{202F}"], ' ', (string) $value);
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');
        $text = preg_replace('/\b([ap])\.?\s?m\.?/iu', '$1m', $text) ?? $text;   // "p. m." -> "pm"

        foreach (['d/m/Y g:i a', 'd/m/Y H:i', 'd/m/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $text);

                if ($date !== false) {
                    return $format === 'd/m/Y' ? $date->startOfDay() : $date;
                }
            } catch (Throwable) {
                // probar el siguiente formato
            }
        }

        return null;
    }
}
