<?php

namespace App\Http\Controllers;

use App\Services\GrupoRosterImportService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GrupoImportController extends Controller
{
    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $book = new Spreadsheet;
            try {
                $sheet = $book->getActiveSheet();
                $sheet->setTitle('Alumnos y grupos');
                $headers = ['Periodo', 'Carrera', 'Semestre', 'Grupo', 'Matrícula', 'Apellido paterno', 'Apellido materno', 'Nombres', 'Género', 'Correo', 'Teléfono', 'Fecha nacimiento', 'Ciudad'];
                $sheet->fromArray($headers, null, 'A1');
                $example = ['2026B', 'INGENIERIA EN SISTEMAS COMPUTACIONALES', 'PRIMER SEMESTRE', 'A', '26000000', 'PEREZ', 'LOPEZ', 'NOMBRE DE EJEMPLO', 'Femenino', '', '', '', ''];
                foreach ($example as $index => $value) {
                    $sheet->setCellValueExplicit([$index + 1, 2], $value, DataType::TYPE_STRING);
                }
                $sheet->getStyle('A1:M1')->getFont()->setBold(true);
                $sheet->getStyle('A1:M1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFEAF2F8');
                $sheet->getStyle('A2:M2')->getFont()->getColor()->setARGB('FF66788A');
                $sheet->getStyle('A2:M2001')->getNumberFormat()->setFormatCode('@');
                foreach (range('A', 'M') as $column) {
                    $sheet->getColumnDimension($column)->setAutoSize(true);
                }
                $sheet->freezePane('A2');
                $sheet->setAutoFilter('A1:M2001');

                $instructions = $book->createSheet();
                $instructions->setTitle('Instrucciones');
                $instructions->fromArray([
                    ['PLANTILLA PARA IMPORTAR ALUMNOS POR GRUPO'],
                    ['Una fila por alumno. Puedes incluir varios grupos en el mismo archivo.'],
                    ['Periodo: código del periodo registrado, por ejemplo 2026B.'],
                    ['Carrera: nombre tal como aparece en Catálogos.'],
                    ['Semestre y grupo: escribe PRIMER SEMESTRE y A, por ejemplo.'],
                    ['Matrícula, apellidos, nombres y género son obligatorios.'],
                    ['Correo, teléfono, fecha de nacimiento y ciudad son opcionales en la plantilla.'],
                    ['Si los datos de grupo se repiten en filas consecutivas, puedes dejarlos vacíos después de la primera fila.'],
                    ['Género: Masculino o Femenino. Fecha: AAAA-MM-DD.'],
                    ['Elimina la fila de ejemplo antes de importar.'],
                ], null, 'A1');
                $instructions->getColumnDimension('A')->setWidth(110);
                $instructions->getStyle('A1:A10')->getAlignment()->setWrapText(true);
                $instructions->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                foreach (range(1, 10) as $row) {
                    $instructions->getRowDimension($row)->setRowHeight($row === 1 ? 30 : 24);
                }

                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, 'plantilla-importacion-grupos.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function stage(Request $request, GrupoRosterImportService $importer): JsonResponse
    {
        $data = $request->validate([
            'stage_token' => ['required', 'uuid'],
            'archivos' => ['required', 'array', 'min:1', 'max:10'],
            'archivos.*' => ['required', 'file', 'max:5120'],
        ], [
            'archivos.required' => 'Selecciona las listas .xls descargadas del portal escolar.',
            'archivos.max' => 'Sube hasta 10 listas por tanda.',
            'archivos.*.max' => 'Cada lista debe pesar 5 MB o menos.',
        ]);

        $count = $importer->stageFiles($data['archivos'], $data['stage_token'], (int) $request->user()->id);

        return response()->json(['files_staged' => $count]);
    }

    public function start(Request $request, GrupoRosterImportService $importer): JsonResponse
    {
        $data = $request->validate([
            'stage_token' => ['required', 'uuid'],
            'id_periodo' => ['nullable', 'integer', 'exists:periodo_escolar,id'],
        ]);
        $result = $importer->startStaged(
            $data['stage_token'],
            isset($data['id_periodo']) ? (int) $data['id_periodo'] : null,
            (int) $request->user()->id,
        );

        return response()->json($result);
    }

    public function continue(Request $request, string $token, GrupoRosterImportService $importer): JsonResponse
    {
        try {
            return response()->json($importer->continue($token, (int) $request->user()->id));
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1364) {
                return response()->json([
                    'message' => 'La base de datos aún exige datos que estas listas no incluyen. Aplica las migraciones de la versión actual con php artisan migrate --force y vuelve a intentarlo; no hace falta ejecutar db:seed.',
                ], 409);
            }

            throw $exception;
        }
    }
}
