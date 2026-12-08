<?php

namespace App\Http\Controllers;

use App\Models\Pat;
use App\Services\PatSemanaImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatSemanaImportController extends Controller
{
    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $book = new Spreadsheet;
            try {
                $sheet = $book->getActiveSheet();
                $sheet->setTitle('Semanas PAT');
                $sheet->fromArray([
                    'Número de semana', 'Nombre', 'Tipo de tutoría', 'Fecha de inicio', 'Fecha de fin',
                    'Temática', 'Objetivos', 'Justificación', 'Estrategias del tutor', 'Acciones', 'Estrategias del tutorado',
                ], null, 'A1');
                for ($week = 1; $week <= 16; $week++) {
                    $row = $week + 1;
                    $sheet->setCellValue("A{$row}", $week);
                    $sheet->setCellValue("B{$row}", 'SEM-'.$week);
                    $sheet->getStyle("D{$row}:E{$row}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                    $validation = $sheet->getCell("C{$row}")->getDataValidation();
                    $validation->setType(DataValidation::TYPE_LIST);
                    $validation->setErrorStyle(DataValidation::STYLE_STOP);
                    $validation->setAllowBlank(true);
                    $validation->setShowInputMessage(true);
                    $validation->setShowErrorMessage(true);
                    $validation->setPromptTitle('Tipo de tutoría');
                    $validation->setPrompt('Selecciona Individual o Grupal.');
                    $validation->setErrorTitle('Opción no válida');
                    $validation->setError('Elige Individual o Grupal de la lista.');
                    $validation->setFormula1('"Individual,Grupal"');
                }
                $sheet->getStyle('A1:K1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $sheet->getStyle('A1:K1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('123858');
                $sheet->getStyle('A1:K1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
                $sheet->getRowDimension(1)->setRowHeight(34);
                $sheet->getStyle('A1:K17')->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
                $sheet->getStyle('D2:E17')->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                $sheet->getColumnDimension('A')->setWidth(17);
                $sheet->getColumnDimension('B')->setWidth(25);
                $sheet->getColumnDimension('C')->setWidth(22);
                $sheet->getColumnDimension('D')->setWidth(18);
                $sheet->getColumnDimension('E')->setWidth(18);
                foreach (range('F', 'K') as $column) {
                    $sheet->getColumnDimension($column)->setWidth(36);
                }
                $sheet->setAutoFilter('A1:K17');
                $sheet->freezePane('A2');

                $instructions = $book->createSheet();
                $instructions->setTitle('Instrucciones');
                $instructions->fromArray([
                    ['PLANTILLA DE SEMANAS DEL PAT'],
                    ['Completa una fila por semana y conserva los encabezados de la primera hoja.'],
                    ['Número de semana y nombre vienen sugeridos; puedes cambiar los títulos.'],
                    ['Tipo de tutoría: selecciona Individual o Grupal.'],
                    ['Fechas: escribe inicio y fin en formato día/mes/año. Ambas fechas son obligatorias por semana.'],
                    ['Contenido: completa temática, objetivos, justificación, estrategias del tutor y acciones.'],
                    ['Estrategias del tutorado es opcional. Las filas sin contenido se ignoran.'],
                    ['Al importar, las semanas se asignan al PAT elegido por número. Si ya existe ese número, se actualiza.'],
                    ['Puedes guardar y subir este archivo Excel (.xlsx) o exportar la hoja de datos a CSV.'],
                ], null, 'A1');
                $instructions->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB('123858');
                $instructions->getColumnDimension('A')->setWidth(115);
                foreach (range(1, 9) as $row) {
                    $instructions->getRowDimension($row)->setRowHeight($row === 1 ? 28 : 24);
                }
                $instructions->getStyle('A1:A9')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
                $book->setActiveSheetIndex(0);

                (new Xlsx($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, 'plantilla-semanas-pat.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function store(Request $request, PatSemanaImportService $importer): RedirectResponse
    {
        $validated = $request->validate([
            'id_pat' => ['required', 'integer', 'exists:pat,id'],
            'archivo' => ['required', 'file', 'extensions:xlsx,xls,csv', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);
        $result = $importer->import($request->file('archivo')->getRealPath(), (int) $validated['id_pat']);
        $message = "Importación lista: {$result['created']} semanas nuevas y {$result['updated']} actualizadas.";

        return redirect()->route('admin.pat.show', $validated['id_pat'])->with('success', $message);
    }
}
