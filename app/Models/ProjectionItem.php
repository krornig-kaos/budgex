<?php

namespace App\Models;

use App\Enums\ProjectionItemStatus;
use Database\Factories\ProjectionItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectionItem extends Model
{
    /** @use HasFactory<ProjectionItemFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'list_id', 'name', 'quantity_milli',
        'estimated_unit_minor', 'estimated_amount_minor',
        'currency_code', 'category_id', 'status',
        'executed_line_id', 'executed_amount_minor',
        'sort_order', 'created_at',
    ];

    protected $casts = [
        'status' => ProjectionItemStatus::class,
        'quantity_milli' => 'integer',
        'estimated_unit_minor' => 'integer',
        'estimated_amount_minor' => 'integer',
        'executed_line_id' => 'integer',
        'executed_amount_minor' => 'integer',
        'sort_order' => 'integer',
        'created_at' => 'string',
    ];

    public function list(): BelongsTo
    {
        return $this->belongsTo(ProjectionList::class, 'list_id');
    }

    public function executedLine(): BelongsTo
    {
        return $this->belongsTo(TransactionLine::class, 'executed_line_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', ProjectionItemStatus::Pending);
    }
}
