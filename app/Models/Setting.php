<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Ajuste global — §4.1.
 *
 * El schema_version replica el formato de datos del usuario (B-8/DP-9), no el
 * número de migración de Laravel. Sirve para validar respaldos importados (CA-2.5).
 *
 * En Fase 0 solo se accede por DB::table(). Si la lógica incluye relaciones,
 * aquí hay un modelo disponible.
 */
class Setting extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];
}
