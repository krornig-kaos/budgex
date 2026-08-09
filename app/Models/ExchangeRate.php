<?php

namespace App\Models;

use Database\Factories\ExchangeRateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRate extends Model
{
    /** @use HasFactory<ExchangeRateFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'base_code', 'quote_code', 'rate_micro',
        'effective_at', 'source', 'label', 'created_at',
    ];

    protected $casts = [
        'rate_micro' => 'string',
        'effective_at' => 'string',
        'created_at' => 'string',
    ];

    public function baseCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'base_code', 'code');
    }

    public function quoteCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'quote_code', 'code');
    }
}
