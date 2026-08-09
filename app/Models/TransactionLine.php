<?php

namespace App\Models;

use Database\Factories\TransactionLineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de detalle de transacción — §4.7.
 *
 * La FK a projection_items se añade en la migración 2026_08_08_000008
 * (cierre del círculo de FKs, §4.11 / B-6).
 */
class TransactionLine extends Model
{
    /** @use HasFactory<TransactionLineFactory> */
    use HasFactory;

    public $timestamps = false;

    public $incrementing = true;

    protected $fillable = [
        'transaction_id', 'description', 'quantity_milli', 'amount_minor',
        'category_id', 'projection_item_id', 'sort_order',
    ];

    protected $casts = [
        'transaction_id' => 'integer',
        'quantity_milli' => 'integer',
        'amount_minor' => 'integer',
        'category_id' => 'integer',
        'projection_item_id' => 'integer',
        'sort_order' => 'integer',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function projectionItem(): BelongsTo
    {
        return $this->belongsTo(ProjectionItem::class, 'projection_item_id');
    }
}
