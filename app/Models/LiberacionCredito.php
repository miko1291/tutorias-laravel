<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiberacionCredito extends Model
{
    public const CREDITOS_REQUERIDOS = 6;

    protected $table = 'liberacion_credito';

    protected $fillable = ['id_alumno', 'id_periodo', 'id_ciclo', 'creditos', 'registrado_por'];

    protected $casts = [
        'id_alumno' => 'integer',
        'id_periodo' => 'integer',
        'id_ciclo' => 'integer',
        'creditos' => 'integer',
        'registrado_por' => 'integer',
    ];

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class, 'id_alumno');
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(PeriodoEscolar::class, 'id_periodo');
    }

    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(CicloEscolar::class, 'id_ciclo');
    }
}
