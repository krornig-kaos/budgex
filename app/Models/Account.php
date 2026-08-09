<?php

namespace App\Models;

use App\Enums\AccountType;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Cuenta — §4.4. Saldo derivado (D-3), nunca almacenado en columna.
 * A lo sumo una is_primary=1 — índice único parcial de §4.4 (CA-0.7, CA-0.8).
 *
 * Métodos:
 *   archive($newPrimary = null)  — cubre CA-0.8 §6.7.
 */
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'name', 'currency_code', 'type',
        'initial_balance_minor', 'is_primary', 'opened_at',
        'icon', 'color', 'sort_order', 'is_archived',
        'created_at', 'updated_at',
    ];

    protected $casts = [
        'type' => AccountType::class,
        'initial_balance_minor' => 'integer',
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
        'is_archived' => 'boolean',
        'opened_at' => 'string',
        'created_at' => 'string',
        'updated_at' => 'string',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $account): void {
            $now = now()->toIso8601String();
            $account->created_at ??= $now;
            $account->updated_at ??= $now;
            $account->opened_at ??= $now;

            // §6.7 / CA-0.7: si no existe todavía ninguna cuenta principal,
            // marcar esta como principal automáticamente al crear la primera.
            if (! static::query()->where('is_primary', true)->exists()) {
                $account->is_primary = true;
            }
        });

        static::updating(function (self $account): void {
            $account->updated_at = now()->toIso8601String();
        });
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'account_id');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(AccountSnapshot::class, 'account_id');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_archived', false);
    }

    public function scopePrimary(Builder $q): Builder
    {
        return $q->where('is_primary', true)->where('is_archived', false);
    }

    /**
     * Archiva la cuenta. §6.7, CA-0.8:
     *   - si es la última no archivada: lanza DomainException.
     *   - si es la principal y hay otras disponibles: exige $newPrimary.
     *   - si no es la principal: archiva sin más.
     *
     * Transaccional: el traslado de is_primary ocurre en la misma operación
     * de base de datos, para que INV-9 nunca se observe violada entre pasos.
     */
    public function archive(?self $newPrimary = null): void
    {
        if ($this->is_archived) {
            return;
        }

        $activeCount = static::where('is_archived', false)->count();

        if ($activeCount <= 1) {
            throw new \DomainException('no se puede archivar la única cuenta no archivada.');
        }

        if ($this->is_primary) {
            if ($newPrimary === null || $newPrimary->is($this) || $newPrimary->is_archived) {
                throw new \DomainException('Debe elegir la nueva cuenta principal antes de archivar.');
            }

            DB::transaction(function () use ($newPrimary): void {
                static::where('id', $this->id)->update(['is_primary' => false]);
                static::where('id', $newPrimary->id)->update(['is_primary' => true]);
                $newPrimary->is_primary = true;
            });
        }

        $this->is_archived = true;
        $this->save();
    }
}
