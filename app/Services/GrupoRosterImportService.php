<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\Carreras;
use App\Models\GrupoLetra;
use App\Models\GrupoMaster;
use App\Models\PeriodoEscolar;
use App\Models\Semestre;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use ZipArchive;

class GrupoRosterImportService
{
    private const MAX_FILES = 100;
    private const MAX_FILE_BYTES = 5_000_000;
    private const MAX_STUDENTS = 20_000;

    /** Prepare the detected groups, then process student accounts in short batches. */
    public function start(string $archivePath, ?int $periodOverride, int $ownerId): array
    {
        $this->cleanupExpiredPlans();

        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages(['archivo' => 'El servidor no tiene habilitado el soporte para archivos ZIP.']);
        }

        $zip = new ZipArchive;
        if ($zip->open($archivePath) !== true) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo abrir el ZIP. Comprueba que el archivo esté completo.']);
        }

        try {
            $sheets = $this->readArchive($zip);
        } finally {
            $zip->close();
        }

        if (! $sheets) {
            throw ValidationException::withMessages(['archivo' => 'El ZIP no contiene listas .xls del formato esperado.']);
        }

        $sheets = $this->removeDuplicateSheets($sheets);
        $conflictingEnrollments = $this->findConflictingEnrollments($sheets);

        $periods = PeriodoEscolar::with('ciclo')->get();
        foreach ($sheets as &$sheet) {
            $sheet['periodo'] = $this->resolvePeriod($sheet['period_code'], $periods, $periodOverride);
            $sheet['career'] = $this->findCatalog(Carreras::query()->get(), $sheet['career_name'], 'carrera');
            $sheet['semester'] = Semestre::query()->where('num_semestre', $sheet['semester_number'])->first();
            $sheet['group_letter'] = GrupoLetra::query()
                ->whereRaw('UPPER(letra_key) = ?', [$sheet['group_letter_key']])
                ->first();

            if (! $sheet['semester']) {
                throw ValidationException::withMessages(['archivo' => 'Falta el semestre '.$sheet['semester_number'].' en el catálogo de semestres.']);
            }
            if (! $sheet['group_letter']) {
                throw ValidationException::withMessages(['archivo' => 'Falta la letra '.$sheet['group_letter_key'].' en el catálogo de grupos.']);
            }
            $this->validatePeriodSemester($sheet['periodo'], $sheet['semester_number']);
        }
        unset($sheet);

        $plan = DB::transaction(function () use ($sheets, $conflictingEnrollments): array {
            $plan = [
                'groups_created' => 0,
                'groups_reused' => 0,
                'duplicate_files' => $this->duplicateCount,
                'files' => count($sheets),
                'students_created' => 0,
                'students_updated' => 0,
                'students_unassigned' => count($conflictingEnrollments),
                'students' => [],
                'seen_enrollments' => [],
            ];

            foreach ($sheets as $sheet) {
                $group = GrupoMaster::query()->firstOrNew([
                    'id_periodo' => $sheet['periodo']->id,
                    'id_carrera' => $sheet['career']->id,
                    'id_semestre' => $sheet['semester']->id,
                    'id_grupoLetra' => $sheet['group_letter']->id,
                ]);

                if ($group->exists) {
                    $plan['groups_reused']++;
                } else {
                    $group->save();
                    $plan['groups_created']++;
                }

                foreach ($sheet['students'] as $studentData) {
                    $key = mb_strtolower($studentData['matricula']);
                    if (isset($plan['seen_enrollments'][$key])) {
                        continue;
                    }
                    $plan['seen_enrollments'][$key] = true;
                    $studentData['id_grupo'] = isset($conflictingEnrollments[$key]) ? 0 : (int) $group->id;
                    $plan['students'][] = $studentData;
                }
            }

            unset($plan['seen_enrollments']);

            return $plan;
        });

        $token = (string) Str::uuid();
        $plan['owner_id'] = $ownerId;
        $plan['position'] = 0;
        $plan['total'] = count($plan['students']);
        $plan['completed'] = false;
        Storage::disk('local')->put($this->planPath($token), json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return [
            'token' => $token,
            'total' => $plan['total'],
            'groups' => $plan['groups_created'] + $plan['groups_reused'],
            'unassigned' => $plan['students_unassigned'],
        ];
    }

    /** Import a small number of students per request to avoid web timeouts during password hashing. */
    public function continue(string $token, int $ownerId, int $batchSize = 20): array
    {
        $plan = $this->loadPlan($token, $ownerId);
        if ($plan['completed']) {
            return $this->progress($token, $plan);
        }

        $batch = array_slice($plan['students'], $plan['position'], $batchSize);
        DB::transaction(function () use (&$plan, $batch): void {
            foreach ($batch as $studentData) {
                $student = Alumno::query()->where('matricula', $studentData['matricula'])->lockForUpdate()->first();
                $isNew = ! $student;
                $student ??= new Alumno;
                $student->fill([
                    'nombres' => $studentData['nombres'],
                    'apellidop' => $studentData['apellidop'],
                    'apellidom' => $studentData['apellidom'],
                    'matricula' => $studentData['matricula'],
                    'genero' => $studentData['genero'],
                    'id_grupo' => $studentData['id_grupo'],
                ] + array_intersect_key($studentData, array_flip(['correo', 'telefono', 'fecha_nac', 'ciudad'])));
                $student->save();

                if (! $student->id_user) {
                    app(AlumnoAccountService::class)->sync($student);
                }

                $plan[$isNew ? 'students_created' : 'students_updated']++;
            }
            $plan['position'] += count($batch);
            $plan['completed'] = $plan['position'] >= $plan['total'];
        });

        Storage::disk('local')->put($this->planPath($token), json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $progress = $this->progress($token, $plan);
        if ($plan['completed']) {
            Storage::disk('local')->delete($this->planPath($token));
        }

        return $progress;
    }

    public function status(string $token, int $ownerId): ?array
    {
        $this->cleanupExpiredPlans();
        if (! preg_match('/^[a-f0-9-]{36}$/i', $token) || ! Storage::disk('local')->exists($this->planPath($token))) {
            return null;
        }

        return $this->progress($token, $this->loadPlan($token, $ownerId));
    }

    private function loadPlan(string $token, int $ownerId): array
    {
        abort_unless(preg_match('/^[a-f0-9-]{36}$/i', $token) && Storage::disk('local')->exists($this->planPath($token)), 404);
        $plan = json_decode(Storage::disk('local')->get($this->planPath($token)), true, 512, JSON_THROW_ON_ERROR);
        abort_unless((int) ($plan['owner_id'] ?? 0) === $ownerId, 404);

        return $plan;
    }

    private function progress(string $token, array $plan): array
    {
        return [
            'token' => $token,
            'processed' => (int) $plan['position'],
            'total' => (int) $plan['total'],
            'completed' => (bool) $plan['completed'],
            'results' => [
                'groups_created' => (int) $plan['groups_created'],
                'groups_reused' => (int) $plan['groups_reused'],
                'students_created' => (int) $plan['students_created'],
                'students_updated' => (int) $plan['students_updated'],
                'students_unassigned' => (int) $plan['students_unassigned'],
                'duplicate_files' => (int) $plan['duplicate_files'],
                'files' => (int) $plan['files'],
            ],
        ];
    }

    private function planPath(string $token): string
    {
        return 'group-imports/'.$token.'.json';
    }

    private function stagingManifestPath(string $token): string
    {
        return 'group-import-staging/'.$token.'.json';
    }

    private function deleteStaging(string $token, array $manifest): void
    {
        $disk = Storage::disk('local');
        foreach ($manifest['files'] ?? [] as $file) {
            $disk->delete($file['path']);
        }
        $disk->delete($this->stagingManifestPath($token));
    }

    private function cleanupExpiredPlans(): void
    {
        $disk = Storage::disk('local');
        foreach (array_merge($disk->allFiles('group-imports'), $disk->allFiles('group-import-staging')) as $path) {
            if (now()->timestamp - $disk->lastModified($path) > 86_400) {
                $disk->delete($path);
            }
        }
    }

    private int $duplicateCount = 0;

    /** Store selected original .xls files in private temporary storage across small requests. */
    public function stageFiles(array $uploads, string $token, int $ownerId): int
    {
        $this->cleanupExpiredPlans();
        abort_unless(preg_match('/^[a-f0-9-]{36}$/i', $token), 422);
        $disk = Storage::disk('local');
        $manifestPath = $this->stagingManifestPath($token);
        $manifest = $disk->exists($manifestPath)
            ? json_decode($disk->get($manifestPath), true, 512, JSON_THROW_ON_ERROR)
            : ['owner_id' => $ownerId, 'files' => [], 'duplicate_files' => 0];
        abort_unless((int) ($manifest['owner_id'] ?? 0) === $ownerId, 404);

        $knownHashes = array_fill_keys(array_column($manifest['files'], 'sha256'), true);
        $seenInThisBatch = [];
        foreach ($uploads as $upload) {
            if (! $upload instanceof UploadedFile || ! in_array(strtolower($upload->getClientOriginalExtension()), ['xls', 'xlsx'], true)) {
                throw ValidationException::withMessages(['archivos' => 'Selecciona archivos .xls del portal o .xlsx de la plantilla.']);
            }
            $sha = hash_file('sha256', $upload->getRealPath());
            if (isset($seenInThisBatch[$sha])) {
                $manifest['duplicate_files']++;
                continue;
            }
            $seenInThisBatch[$sha] = true;
            if (isset($knownHashes[$sha])) {
                continue;
            }
            if (count($manifest['files']) >= self::MAX_FILES) {
                throw ValidationException::withMessages(['archivos' => 'Se admiten hasta '.self::MAX_FILES.' listas en una importación.']);
            }

            $extension = strtolower($upload->getClientOriginalExtension());
            $path = 'group-import-staging/'.$token.'/'.Str::uuid().'.'.$extension;
            if (! $disk->putFileAs(dirname($path), $upload, basename($path))) {
                throw ValidationException::withMessages(['archivos' => 'No se pudo guardar temporalmente una de las listas. Intenta de nuevo.']);
            }
            $manifest['files'][] = [
                'path' => $path,
                'name' => basename($upload->getClientOriginalName()),
                'sha256' => $sha,
            ];
            $knownHashes[$sha] = true;
        }

        $disk->put($manifestPath, json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return count($manifest['files']);
    }

    /** Build a private archive from staged lists and begin automatic processing. */
    public function startStaged(string $stageToken, ?int $periodOverride, int $ownerId): array
    {
        abort_unless(preg_match('/^[a-f0-9-]{36}$/i', $stageToken), 404);
        $disk = Storage::disk('local');
        $manifestPath = $this->stagingManifestPath($stageToken);
        abort_unless($disk->exists($manifestPath), 404, 'La selección de archivos venció. Vuelve a seleccionar las listas.');
        $manifest = json_decode($disk->get($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        abort_unless((int) ($manifest['owner_id'] ?? 0) === $ownerId, 404);
        if (! count($manifest['files'] ?? [])) {
            throw ValidationException::withMessages(['archivos' => 'Selecciona al menos una lista .xls.']);
        }

        $zipPath = 'group-import-staging/'.$stageToken.'.zip';
        $zipAbsolutePath = $disk->path($zipPath);
        $zip = new ZipArchive;
        if ($zip->open($zipAbsolutePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw ValidationException::withMessages(['archivos' => 'No se pudieron preparar las listas para importarlas.']);
        }
        foreach ($manifest['files'] as $index => $file) {
            $zip->addFile($disk->path($file['path']), sprintf('%03d-%s', $index + 1, $file['name']));
        }
        $zip->close();

        try {
            $result = $this->start($zipAbsolutePath, $periodOverride, $ownerId);
            if ($manifest['duplicate_files'] ?? 0) {
                $planPath = $this->planPath($result['token']);
                $plan = json_decode($disk->get($planPath), true, 512, JSON_THROW_ON_ERROR);
                $plan['duplicate_files'] += (int) $manifest['duplicate_files'];
                $disk->put($planPath, json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            }
            $this->deleteStaging($stageToken, $manifest);

            return $result;
        } finally {
            $disk->delete($zipPath);
        }
    }

    private function readArchive(ZipArchive $zip): array
    {
        if ($zip->numFiles > self::MAX_FILES) {
            throw ValidationException::withMessages(['archivo' => 'El ZIP admite hasta '.self::MAX_FILES.' archivos.']);
        }

        $sheets = [];
        $totalStudents = 0;
        $totalBytes = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if (! is_string($name) || str_ends_with($name, '/')) {
                continue;
            }
            if (! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['xls', 'xlsx'], true)) {
                continue;
            }

            $stat = $zip->statIndex($index);
            if (! $stat || (int) $stat['size'] > self::MAX_FILE_BYTES) {
                throw ValidationException::withMessages(['archivo' => 'Cada lista debe pesar 5 MB o menos.']);
            }
            $totalBytes += (int) $stat['size'];
            if ($totalBytes > 50_000_000) {
                throw ValidationException::withMessages(['archivo' => 'El contenido total del ZIP no puede superar 50 MB descomprimido.']);
            }
            $content = $zip->getFromIndex($index);
            if (! is_string($content) || $content === '') {
                throw ValidationException::withMessages(['archivo' => 'No se pudo leer el archivo '.$name.'.']);
            }

            $parsedSheets = $this->parseSheet($content, basename($name));
            foreach (array_is_list($parsedSheets) ? $parsedSheets : [$parsedSheets] as $sheet) {
                $totalStudents += count($sheet['students']);
                if ($totalStudents > self::MAX_STUDENTS) {
                    throw ValidationException::withMessages(['archivo' => 'El archivo supera el límite de '.number_format(self::MAX_STUDENTS).' alumnos.']);
                }
                $sheets[] = $sheet;
            }
        }

        return $sheets;
    }

    private function parseSheet(string $html, string $filename): array
    {
        if (stripos($html, '<html') === false) {
            return $this->parseSpreadsheet($html, $filename);
        }

        $previous = libxml_use_internal_errors(true);
        $document = new \DOMDocument;
        $loaded = $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $loaded) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo leer la lista '.$filename.'.']);
        }

        $xpath = new \DOMXPath($document);
        $career = trim((string) $xpath->evaluate('string(//h2[1])'));
        $paragraphs = [];
        foreach ($xpath->query('//p') as $paragraph) {
            $paragraphs[] = trim(preg_replace('/\s+/u', ' ', $paragraph->textContent) ?? '');
        }
        $periodCode = $this->metadataValue($paragraphs, 'Periodo');
        $semesterName = $this->metadataValue($paragraphs, 'Semestre');
        $groupLetter = strtoupper($this->metadataValue($paragraphs, 'Grupo'));

        if ($career === '' || ! preg_match('/^(\d{4})([AB])$/i', $periodCode, $periodMatch)) {
            throw ValidationException::withMessages(['archivo' => 'La lista '.$filename.' necesita carrera y periodo con formato AAAAB, por ejemplo 2026B.']);
        }
        if (! preg_match('/^[A-Z]$/', $groupLetter)) {
            throw ValidationException::withMessages(['archivo' => 'La lista '.$filename.' no tiene una letra de grupo válida.']);
        }

        $semesterMap = [
            'PRIMER SEMESTRE' => 1, 'SEGUNDO SEMESTRE' => 2,
            'TERCER SEMESTRE' => 3, 'CUARTO SEMESTRE' => 4,
            'QUINTO SEMESTRE' => 5, 'SEXTO SEMESTRE' => 6,
        ];
        $semesterNumber = $semesterMap[$this->normalize($semesterName)] ?? null;
        if (! $semesterNumber) {
            throw ValidationException::withMessages(['archivo' => 'No se reconoce el semestre de la lista '.$filename.'.']);
        }

        $rows = $xpath->query('//table[1]//tr');
        if (! $rows || $rows->length < 2) {
            throw ValidationException::withMessages(['archivo' => 'La lista '.$filename.' no contiene alumnos.']);
        }

        $headers = [];
        foreach ($rows->item(0)->childNodes as $position => $cell) {
            if (! in_array($cell->nodeName, ['th', 'td'], true)) {
                continue;
            }
            $headers[$this->normalize($cell->textContent)] = count($headers);
        }
        $required = ['MATRICULA', 'APELLIDO PATERNO', 'APELLIDO MATERNO', 'NOMBRES', 'GENERO'];
        if (array_diff($required, array_keys($headers))) {
            throw ValidationException::withMessages(['archivo' => 'La lista '.$filename.' no incluye las columnas de matrícula, apellidos, nombres y género.']);
        }

        $students = [];
        $seen = [];
        for ($rowIndex = 1; $rowIndex < $rows->length; $rowIndex++) {
            $cells = [];
            foreach ($rows->item($rowIndex)->childNodes as $cell) {
                if (in_array($cell->nodeName, ['th', 'td'], true)) {
                    $cells[] = trim(preg_replace('/\s+/u', ' ', $cell->textContent) ?? '');
                }
            }
            if (! array_filter($cells, fn ($value) => $value !== '')) {
                continue;
            }
            $get = fn (string $column): string => trim((string) ($cells[$headers[$column]] ?? ''));
            $matricula = $get('MATRICULA');
            $gender = match ($this->normalize($get('GENERO'))) {
                'MASCULINO', 'M' => 0,
                'FEMENINO', 'F' => 1,
                default => null,
            };
            $student = [
                'matricula' => $matricula,
                'apellidop' => $get('APELLIDO PATERNO'),
                'apellidom' => $get('APELLIDO MATERNO'),
                'nombres' => $get('NOMBRES'),
                'genero' => $gender,
            ];
            if ($matricula === '' || $student['apellidop'] === '' || $student['apellidom'] === '' || $student['nombres'] === '' || $gender === null) {
                throw ValidationException::withMessages(['archivo' => 'La lista '.$filename.' contiene una fila incompleta o con género no reconocido.']);
            }
            $normalizedId = mb_strtolower($matricula);
            if (isset($seen[$normalizedId])) {
                throw ValidationException::withMessages(['archivo' => 'La matrícula '.$matricula.' está repetida en '.$filename.'.']);
            }
            $seen[$normalizedId] = true;
            $students[] = $student;
        }

        return [
            'filename' => $filename,
            'period_code' => $periodMatch[1].strtoupper($periodMatch[2]),
            'career_name' => $career,
            'semester_number' => $semesterNumber,
            'group_letter_key' => $groupLetter,
            'students' => $students,
        ];
    }

    private function metadataValue(array $paragraphs, string $label): string
    {
        foreach ($paragraphs as $paragraph) {
            if (preg_match('/^'.preg_quote($label, '/').':\s*(.+)$/iu', $paragraph, $match)) {
                return trim($match[1]);
            }
        }

        return '';
    }

    /** Read the standard .xlsx template with group metadata in each row. */
    private function parseSpreadsheet(string $content, string $filename): array
    {
        $path = tempnam(sys_get_temp_dir(), 'grupo-import-');
        if ($path === false || file_put_contents($path, $content) === false) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo preparar el archivo '.$filename.'.']);
        }

        $book = null;
        try {
            $type = IOFactory::identify($path, ['Xls', 'Xlsx']);
            $reader = IOFactory::createReader($type);
            $reader->setReadDataOnly(true);
            $info = $reader->listWorksheetInfo($path)[0] ?? null;
            if (! $info || $info['totalRows'] > self::MAX_STUDENTS + 1 || $info['totalColumns'] > 30) {
                throw ValidationException::withMessages(['archivo' => 'El archivo '.$filename.' supera los límites de filas o columnas.']);
            }
            $reader->setLoadSheetsOnly($info['worksheetName']);
            $book = $reader->load($path);
            $sheet = $book->getSheet(0);
            $headers = [];
            $aliases = [
                'PERIODO ESCOLAR' => 'PERIODO', 'PERIODO' => 'PERIODO',
                'CARRERA' => 'CARRERA', 'SEMESTRE' => 'SEMESTRE',
                'GRUPO LETRA' => 'GRUPO', 'GRUPO' => 'GRUPO',
                'MATRICULA' => 'MATRICULA',
                'APELLIDOP' => 'APELLIDO PATERNO', 'APELLIDO PATERNO' => 'APELLIDO PATERNO',
                'APELLIDOM' => 'APELLIDO MATERNO', 'APELLIDO MATERNO' => 'APELLIDO MATERNO',
                'NOMBRES' => 'NOMBRES', 'GENERO' => 'GENERO',
                'CORREO' => 'CORREO', 'TELEFONO' => 'TELEFONO',
                'FECHA NAC' => 'FECHA NAC', 'FECHA NACIMIENTO' => 'FECHA NAC',
                'CIUDAD' => 'CIUDAD',
            ];
            for ($column = 1; $column <= $info['totalColumns']; $column++) {
                $header = $this->normalizeHeader((string) $sheet->getCell([$column, 1])->getFormattedValue());
                $key = $aliases[$header] ?? null;
                if ($key) {
                    if (isset($headers[$key])) {
                        throw ValidationException::withMessages(['archivo' => 'La columna '.$key.' está repetida en '.$filename.'.']);
                    }
                    $headers[$key] = $column;
                }
            }

            $required = ['PERIODO', 'CARRERA', 'SEMESTRE', 'GRUPO', 'MATRICULA', 'APELLIDO PATERNO', 'APELLIDO MATERNO', 'NOMBRES', 'GENERO'];
            if (array_diff($required, array_keys($headers))) {
                throw ValidationException::withMessages(['archivo' => 'La plantilla de '.$filename.' requiere periodo, carrera, semestre, grupo, matrícula, apellidos, nombres y género.']);
            }

            $semesterMap = [
                '1' => 1, 'PRIMER SEMESTRE' => 1,
                '2' => 2, 'SEGUNDO SEMESTRE' => 2,
                '3' => 3, 'TERCER SEMESTRE' => 3,
                '4' => 4, 'CUARTO SEMESTRE' => 4,
                '5' => 5, 'QUINTO SEMESTRE' => 5,
                '6' => 6, 'SEXTO SEMESTRE' => 6,
            ];
            $metadata = ['PERIODO' => '', 'CARRERA' => '', 'SEMESTRE' => '', 'GRUPO' => ''];
            $students = [];
            $seen = [];
            for ($row = 2; $row <= $info['totalRows']; $row++) {
                foreach (array_keys($metadata) as $key) {
                    $value = trim((string) $sheet->getCell([$headers[$key], $row])->getFormattedValue());
                    if ($value !== '') {
                        $metadata[$key] = $value;
                    }
                }
                $value = fn (string $key): string => isset($headers[$key])
                    ? trim((string) $sheet->getCell([$headers[$key], $row])->getFormattedValue())
                    : '';
                $matricula = $value('MATRICULA');
                if ($matricula === '' && $value('NOMBRES') === '' && $value('APELLIDO PATERNO') === '') {
                    continue;
                }

                $periodCode = strtoupper(trim($metadata['PERIODO']));
                if (! preg_match('/^(\d{4})([AB])$/', $periodCode, $periodMatch)) {
                    throw ValidationException::withMessages(['archivo' => 'La fila '.$row.' de '.$filename.' no tiene un periodo como 2026B.']);
                }
                $semesterKey = $this->normalize($metadata['SEMESTRE']);
                $semesterNumber = $semesterMap[$semesterKey] ?? null;
                $groupLetter = strtoupper(trim($metadata['GRUPO']));
                if (! $semesterNumber || ! preg_match('/^[A-Z]$/', $groupLetter) || trim($metadata['CARRERA']) === '') {
                    throw ValidationException::withMessages(['archivo' => 'Completa periodo, carrera, semestre y grupo en la fila '.$row.' de '.$filename.'.']);
                }

                $gender = match ($this->normalize($value('GENERO'))) {
                    'MASCULINO', 'M' => 0,
                    'FEMENINO', 'F' => 1,
                    default => null,
                };
                $student = [
                    'matricula' => $matricula,
                    'apellidop' => $value('APELLIDO PATERNO'),
                    'apellidom' => $value('APELLIDO MATERNO'),
                    'nombres' => $value('NOMBRES'),
                    'genero' => $gender,
                ];
                if ($matricula === '' || $student['apellidop'] === '' || $student['apellidom'] === '' || $student['nombres'] === '' || $gender === null) {
                    throw ValidationException::withMessages(['archivo' => 'La fila '.$row.' de '.$filename.' contiene datos incompletos o género no reconocido.']);
                }
                $normalizedId = mb_strtolower($matricula);
                if (isset($seen[$normalizedId])) {
                    throw ValidationException::withMessages(['archivo' => 'La matrícula '.$matricula.' aparece más de una vez en '.$filename.'.']);
                }
                $seen[$normalizedId] = true;

                foreach (['CORREO' => 'correo', 'TELEFONO' => 'telefono', 'CIUDAD' => 'ciudad'] as $column => $field) {
                    $optional = $value($column);
                    if ($optional !== '') {
                        $student[$field] = $optional;
                    }
                }
                if (isset($headers['FECHA NAC'])) {
                    $cell = $sheet->getCell([$headers['FECHA NAC'], $row]);
                    $date = $cell->getValue();
                    if ($date instanceof \DateTimeInterface) {
                        $student['fecha_nac'] = $date->format('Y-m-d');
                    } elseif (is_numeric($date) && ExcelDate::isDateTime($cell)) {
                        $student['fecha_nac'] = ExcelDate::excelToDateTimeObject((float) $date)->format('Y-m-d');
                    } elseif ($value('FECHA NAC') !== '') {
                        $student['fecha_nac'] = $value('FECHA NAC');
                        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $student['fecha_nac'])) {
                            throw ValidationException::withMessages(['archivo' => 'La fecha de nacimiento de la fila '.$row.' debe tener formato AAAA-MM-DD.']);
                        }
                    }
                }

                $students[] = $student + [
                    'period_code' => $periodMatch[1].$periodMatch[2],
                    'career_name' => trim($metadata['CARRERA']),
                    'semester_number' => $semesterNumber,
                    'group_letter_key' => $groupLetter,
                ];
            }

            if (! $students) {
                throw ValidationException::withMessages(['archivo' => 'La plantilla '.$filename.' no contiene alumnos.']);
            }

            $groups = [];
            foreach ($students as $student) {
                $key = implode('|', [$student['period_code'], $this->normalize($student['career_name']), $student['semester_number'], $student['group_letter_key']]);
                $groups[$key] ??= [
                    'period_code' => $student['period_code'],
                    'career_name' => $student['career_name'],
                    'semester_number' => $student['semester_number'],
                    'group_letter_key' => $student['group_letter_key'],
                    'students' => [],
                    'filename' => $filename,
                ];
                unset($student['period_code'], $student['career_name'], $student['semester_number'], $student['group_letter_key']);
                $groups[$key]['students'][] = $student;
            }

            return array_values($groups);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages(['archivo' => 'No se pudo leer la plantilla '.$filename.'. Descarga una nueva y vuelve a intentarlo.']);
        } finally {
            $book?->disconnectWorksheets();
            @unlink($path);
        }
    }

    private function normalizeHeader(string $value): string
    {
        return $this->normalize(str_replace(['_', '-'], ' ', $value));
    }

    private function removeDuplicateSheets(array $sheets): array
    {
        $byGroup = [];
        $unique = [];
        $this->duplicateCount = 0;
        foreach ($sheets as $sheet) {
            $key = implode('|', [
                $sheet['period_code'],
                $this->normalize($sheet['career_name']),
                $sheet['semester_number'],
                $sheet['group_letter_key'],
            ]);
            $signature = hash('sha256', json_encode($sheet['students'], JSON_UNESCAPED_UNICODE));
            if (isset($byGroup[$key])) {
                if ($byGroup[$key] !== $signature) {
                    throw ValidationException::withMessages(['archivo' => 'Hay más de una lista distinta para el mismo grupo '.$sheet['career_name'].' · semestre '.$sheet['semester_number'].' · grupo '.$sheet['group_letter_key'].'.']);
                }
                $this->duplicateCount++;
                continue;
            }
            $byGroup[$key] = $signature;
            $unique[] = $sheet;
        }

        return $unique;
    }

    private function findConflictingEnrollments(array $sheets): array
    {
        $enrollments = [];
        foreach ($sheets as $sheet) {
            $groupName = $sheet['career_name'].' · Semestre '.$sheet['semester_number'].' · Grupo '.$sheet['group_letter_key'];
            foreach ($sheet['students'] as $student) {
                $key = mb_strtolower($student['matricula']);
                $enrollments[$key] ??= ['matricula' => $student['matricula'], 'groups' => []];
                $enrollments[$key]['groups'][$groupName] = true;
            }
        }

        return array_fill_keys(array_keys(array_filter(
            $enrollments,
            fn (array $item): bool => count($item['groups']) > 1,
        )), true);
    }

    private function findCatalog($items, string $name, string $catalog): mixed
    {
        $normalized = $this->normalize($name);
        $match = $items->first(fn ($item) => $this->normalize((string) $item->nombre) === $normalized);
        if (! $match) {
            throw ValidationException::withMessages(['archivo' => 'No se encontró la '.$catalog.' «'.$name.'» en el catálogo. Agrégala y vuelve a importar.']);
        }

        return $match;
    }

    private function resolvePeriod(string $code, $periods, ?int $periodOverride): PeriodoEscolar
    {
        preg_match('/^(\d{4})([AB])$/', $code, $match);
        $year = $match[1];
        $letter = $match[2];
        $matches = $periods->filter(function (PeriodoEscolar $period) use ($year, $letter): bool {
            if (strtoupper((string) $period->letra_periodo) !== $letter) {
                return false;
            }
            $cycleYear = $period->ciclo?->fecha_inicial?->format('Y');
            $haystack = $this->normalize(implode(' ', [$period->nombre, $period->ciclo?->nombre]));

            return $cycleYear === $year || str_contains($haystack, $year);
        });

        if ($periodOverride) {
            $selected = $periods->firstWhere('id', $periodOverride);
            if (! $selected || ! $matches->contains('id', $selected->id)) {
                throw ValidationException::withMessages(['id_periodo' => 'El periodo elegido no corresponde al código '.$code.' que viene en las listas.']);
            }

            return $selected;
        }
        if ($matches->count() !== 1) {
            $message = $matches->isEmpty()
                ? 'No existe un periodo escolar de catálogo que coincida con '.$code.'. Créalo en Catálogos antes de importar.'
                : 'Hay varios periodos que coinciden con '.$code.'. Selecciona el destino en el formulario para continuar.';
            throw ValidationException::withMessages(['id_periodo' => $message]);
        }

        return $matches->first();
    }

    private function validatePeriodSemester(PeriodoEscolar $period, int $semester): void
    {
        $letter = strtoupper((string) $period->letra_periodo);
        $allowed = $letter === 'A' ? [2, 4, 6] : ($letter === 'B' ? [1, 3, 5] : range(1, 6));
        if (! in_array($semester, $allowed, true)) {
            throw ValidationException::withMessages(['archivo' => 'El semestre '.$semester.' no corresponde al bloque '.$letter.' del periodo '.$period->nombre.'.']);
        }
    }

    private function normalize(string $value): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/u', ' ', Str::ascii($value)) ?? ''));
    }
}
