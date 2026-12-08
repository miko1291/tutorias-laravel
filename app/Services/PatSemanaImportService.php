<?php

namespace App\Services;

use App\Models\Semana;
use App\Support\RichTextSanitizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class PatSemanaImportService
{
    public const HEADERS = [
        'numero_de_semana',
        'nombre',
        'tipo_de_tutoria',
        'fecha_de_inicio',
        'fecha_de_fin',
        'tematica',
        'objetivos',
        'justificacion',
        'estrategias_del_tutor',
        'acciones',
        'estrategias_del_tutorado',
    ];

    private const HEADER_ALIASES = [
        'numero_de_semana' => 'num_semana', 'num_semana' => 'num_semana',
        'nombre' => 'nombre',
        'tipo_de_tutoria' => 'tipo_tutoria', 'tipo_tutoria' => 'tipo_tutoria',
        'fecha_de_inicio' => 'fecha_inicio', 'fecha_inicio' => 'fecha_inicio',
        'fecha_de_fin' => 'fecha_fin', 'fecha_fin' => 'fecha_fin',
        'tematica' => 'tematica', 'objetivos' => 'objetivos',
        'justificacion' => 'justificacion',
        'estrategias_del_tutor' => 'estrategias_tutor', 'estrategias_tutor' => 'estrategias_tutor',
        'acciones' => 'acciones',
        'estrategias_del_tutorado' => 'estrategias_tutorado', 'estrategias_tutorado' => 'estrategias_tutorado',
    ];

    public function import(string $path, int $patId): array
    {
        $book = null;
        try {
            $type = IOFactory::identify($path, ['Xlsx', 'Xls', 'Csv']);
            $reader = IOFactory::createReader($type);
            $info = $reader->listWorksheetInfo($path)[0];
            if ($info['totalRows'] > 102 || $info['totalColumns'] > count(self::HEADERS)) {
                throw ValidationException::withMessages(['archivo' => 'La plantilla admite hasta 100 semanas y 11 columnas.']);
            }
            $reader->setLoadSheetsOnly($info['worksheetName']);
            $reader->setReadFilter(new class implements IReadFilter
            {
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= 102 && Coordinate::columnIndexFromString($columnAddress) <= count(PatSemanaImportService::HEADERS);
                }
            });
            $book = $reader->load($path);
            $sheet = $book->getSheet(0);
            $columns = [];
            for ($column = 1; $column <= $info['totalColumns']; $column++) {
                $header = Str::snake(Str::ascii(trim((string) $sheet->getCell([$column, 1])->getValue())));
                $field = self::HEADER_ALIASES[$header] ?? null;
                if ($field !== null) {
                    if (isset($columns[$field])) {
                        throw ValidationException::withMessages(['archivo' => "La columna {$header} está repetida."]);
                    }
                    $columns[$field] = $column;
                }
            }
            $required = ['num_semana', 'nombre', 'tipo_tutoria', 'fecha_inicio', 'fecha_fin', 'tematica', 'objetivos', 'justificacion', 'estrategias_tutor', 'acciones'];
            $missing = array_diff($required, array_keys($columns));
            if ($missing) {
                throw ValidationException::withMessages(['archivo' => 'Faltan columnas obligatorias. Descarga la plantilla oficial y conserva sus encabezados.']);
            }

            $rows = [];
            $errors = [];
            $seenWeeks = [];
            for ($rowNumber = 2; $rowNumber <= $info['totalRows']; $rowNumber++) {
                $data = [];
                $hasFormula = false;
                foreach ($columns as $field => $column) {
                    $cell = $sheet->getCell([$column, $rowNumber]);
                    if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                        $hasFormula = true;
                        $data[$field] = '';
                    } elseif (in_array($field, ['fecha_inicio', 'fecha_fin'], true)) {
                        $data[$field] = $this->dateValue($cell);
                    } else {
                        $data[$field] = trim((string) $cell->getFormattedValue());
                    }
                }
                $meaningfulFields = ['tipo_tutoria', 'fecha_inicio', 'fecha_fin', 'tematica', 'objetivos', 'justificacion', 'estrategias_tutor', 'acciones', 'estrategias_tutorado'];
                if (! $hasFormula && count(array_filter(array_intersect_key($data, array_flip($meaningfulFields)), fn ($value) => $value !== '')) === 0) {
                    continue;
                }

                $data['tipo_tutoria'] = match (Str::lower($data['tipo_tutoria'])) {
                    'individual', 'tutoria individual', 'tutoría individual', '1' => 1,
                    'grupal', 'tutoria grupal', 'tutoría grupal', '2' => 2,
                    default => $data['tipo_tutoria'],
                };
                $data['id_pat'] = $patId;
                $validator = Validator::make($data, [
                    'num_semana' => ['required', 'integer', 'min:1', 'max:100'],
                    'nombre' => ['required', 'string', 'max:100'],
                    'tipo_tutoria' => ['required', 'integer', 'in:1,2'],
                    'fecha_inicio' => ['required', 'date_format:Y-m-d'],
                    'fecha_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio'],
                    'tematica' => ['required', 'string', 'max:20000'],
                    'objetivos' => ['required', 'string', 'max:20000'],
                    'justificacion' => ['required', 'string', 'max:20000'],
                    'estrategias_tutor' => ['required', 'string', 'max:20000'],
                    'acciones' => ['required', 'string', 'max:20000'],
                    'estrategias_tutorado' => ['nullable', 'string', 'max:20000'],
                ], [
                    'tipo_tutoria.in' => 'El tipo debe ser Individual o Grupal.',
                    'fecha_inicio.required' => 'Indica la fecha de inicio.',
                    'fecha_fin.required' => 'Indica la fecha de fin.',
                    'fecha_fin.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
                ]);
                $messages = $validator->errors()->all();
                if ($hasFormula) {
                    $messages[] = 'Sustituye las fórmulas por valores antes de importar.';
                }
                $weekKey = (string) ($data['num_semana'] ?? '');
                if ($weekKey !== '' && isset($seenWeeks[$weekKey])) {
                    $messages[] = 'El número de semana se repite en el archivo.';
                }
                $seenWeeks[$weekKey] = true;
                if ($messages) {
                    $errors["fila_{$rowNumber}"] = "Fila {$rowNumber}: ".implode(' ', $messages);
                }
                $rows[$rowNumber] = $data;
            }
            if (! $rows) {
                throw ValidationException::withMessages(['archivo' => 'No hay semanas completas para importar. Completa los campos y las fechas de cada fila.']);
            }
            if ($errors) {
                throw ValidationException::withMessages(array_slice($errors, 0, 100, true));
            }

            return DB::transaction(function () use ($rows, $patId): array {
                $created = 0;
                $updated = 0;
                foreach ($rows as $data) {
                    foreach (['tematica', 'objetivos', 'justificacion', 'estrategias_tutor', 'acciones', 'estrategias_tutorado'] as $field) {
                        $data[$field] = RichTextSanitizer::clean($data[$field] ?? '');
                    }
                    $week = Semana::query()->where('id_pat', $patId)->where('num_semana', $data['num_semana'])->first();
                    if ($week) {
                        $week->fill($data)->save();
                        $updated++;
                    } else {
                        Semana::create($data);
                        $created++;
                    }
                }

                return ['created' => $created, 'updated' => $updated];
            });
        } catch (\PhpOffice\PhpSpreadsheet\Exception|\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo leer el archivo. Descarga la plantilla y sube un Excel o CSV válido.']);
        } finally {
            $book?->disconnectWorksheets();
        }
    }

    private function dateValue(\PhpOffice\PhpSpreadsheet\Cell\Cell $cell): string
    {
        $value = $cell->getValue();
        if ($value === null || trim((string) $value) === '') {
            return '';
        }
        if (is_numeric($value) && Date::isDateTime($cell)) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        $text = trim((string) $cell->getFormattedValue());
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            try {
                return Carbon::createFromFormat('!'.$format, $text)->format('Y-m-d');
            } catch (\Throwable) {
                // Try the next accepted date format.
            }
        }

        return $text;
    }
}
