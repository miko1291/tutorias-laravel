<?php

namespace App\Http\Controllers;

use App\Services\GrupoRosterImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GrupoImportController extends Controller
{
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
        return response()->json($importer->continue($token, (int) $request->user()->id));
    }
}
