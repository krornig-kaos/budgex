<?php

namespace App\Models;

use App\Enums\CategoryKind;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categoría — §4.5.
 *   - Jerarquía de un solo nivel: una categoría con parent_id no puede tener hijas.
 *   - Existe una categoría de sistema "Sin categoría" por cada kind (no archivable).
 */
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'name', 'kind', 'parent_id', 'icon', 'color', 'is_archived', 'created_at',
    ];

    protected $casts = [
        'kind' => CategoryKind::class,
        'parent_id' => 'integer',
        'is_archived' => 'boolean',
        'created_at' => 'string',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function scopeOfKind(Builder $q, CategoryKind $kind): Builder
    {
        return $q->where('kind', $kind->value);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_archived', false);
    }

    public function scopeSystemUngategorized(Builder $q): Builder
    {
        return $q->where('name', 'Sin categoría')->where('is_archived', false);
    }
}
