<?php

namespace App\Models;

use Database\Factories\AccountSnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Instantánea de saldo — §4.9. Caché reconstruible, nunca fuente de verdad (D-3).
 * Se invalida insertar/editar/borrar tx con fecha F (as_of_date >= F).
 */
class AccountSnapshot extends Model
{
    /** @use HasFactory<AccountSnapshotFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $table = 'account_snapshots';

    protected $primaryKey = ['account_id', 'as_of_date'];

    public $incrementing = false;

    protected $fillable = ['account_id', 'as_of_date', 'balance_minor', 'computed_at'];

    protected $casts = [
        'account_id' => 'integer',
        'balance_minor' => 'integer',
        'computed_at' => 'string',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
