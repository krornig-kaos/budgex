<?php

namespace App\Models;

use App\Enums\ProjectionListKind;
use App\Enums\ProjectionListStatus;
use Database\Factories\ProjectionListFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectionList extends Model
{
    /** @use HasFactory<ProjectionListFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'name', 'kind', 'status', 'currency_code',
        'target_date', 'default_category_id',
        'created_at', 'closed_at',
    ];

    protected $casts = [
        'kind' => ProjectionListKind::class,
        'status' => ProjectionListStatus::class,
        'created_at' => 'string',
        'closed_at' => 'string',
        'default_category_id' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ProjectionItem::class, 'list_id');
    }
}
