<?php

namespace App\Http\Controllers;

use App\Services\GrupoRosterImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GrupoImportController extends Controller
{
    public function store(Request $request, GrupoRosterImportService $importer): RedirectResponse
    {
        $data = $request->validate([
            'archivo' => ['required', 'file', 'mimes:zip', 'max:51200'],
            'id_periodo' => ['nullable', 'integer', 'exists:periodo_escolar,id'],
        ], [
            'archivo.required' => 'Selecciona el ZIP con las listas de grupos.',
            'archivo.mimes' => 'Usa un archivo ZIP que contenga las listas .xls descargadas del portal escolar.',
            'archivo.max' => 'El ZIP debe pesar 50 MB o menos.',
        ]);

        $result = $importer->start(
            $request->file('archivo')->getRealPath(),
            isset($data['id_periodo']) ? (int) $data['id_periodo'] : null,
            (int) $request->user()->id,
        );

        return redirect('/admin/groups?import_token='.$result['token'])
            ->with('success', 'Se detectaron '.$result['groups'].' grupos y '.$result['total'].' alumnos. Iniciando la importación automática.');
    }

    public function continue(Request $request, string $token, GrupoRosterImportService $importer): JsonResponse
    {
        return response()->json($importer->continue($token, (int) $request->user()->id));
    }
}
