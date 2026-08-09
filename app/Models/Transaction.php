<?php

namespace App\Models;

use App\Enums\TransactionSource;
use App\Enums\TransactionType;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Transacción — §4.6.
 *
 * `[DEBE]` rate_micro se persiste congelado en dirección grande (rate_quote per
 * unit of rate_base, ×1e6).Nunca nativa→base (ver §4.6, INV-4, B-5).
 *
 * Signo según tabla de §4.6 — INV-1自动化 mediante tipo, no por entrada.
 */
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    use SoftDeletes;

    public const DELETED_AT = 'deleted_at';

    public $timestamps = false;

    protected $fillable = [
        'type', 'account_id', 'category_id',
        'amount_minor', 'currency_code', 'base_amount_minor',
        'rate_micro', 'rate_base_code', 'rate_quote_code', 'rate_id',
        'input_amount_minor', 'input_currency_code',
        'payee', 'note', 'occurred_at',
        'transfer_group_id', 'source',
        'created_at', 'updated_at', 'deleted_at',
    ];

    protected $casts = [
        'type' => TransactionType::class,
        'source' => TransactionSource::class,
        'amount_minor' => 'integer',
        'base_amount_minor' => 'integer',
        'rate_micro' => 'string',
        'rate_id' => 'integer',
        'input_amount_minor' => 'integer',
        'occurred_at' => 'string',
        'created_at' => 'string',
        'updated_at' => 'string',
        'deleted_at' => 'string',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $tx): void {
            $now = now()->toIso8601String();
            $tx->created_at ??= $now;
            $tx->updated_at ??= $now;
        });

        static::updating(function (self $tx): void {
            $tx->updated_at = now()->toIso8601String();
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TransactionLine::class, 'transaction_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'code');
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->whereNull('deleted_at');
    }

    public function scopeForAccount(Builder $q, int $accountId): Builder
    {
        return $q->where('account_id', $accountId);
    }

    public function scopeOfType(Builder $q, TransactionType $type): Builder
    {
        return $q->where('type', $type->value);
    }
}
