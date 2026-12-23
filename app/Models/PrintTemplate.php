<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToWorkspace;

class PrintTemplate extends Model
{
    use BelongsToWorkspace;

    protected $fillable = [
        'document_type',
        'name',
        'is_default',
        'config',
        'schema_version',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'config' => 'array',
            'schema_version' => 'integer',
        ];
    }

    public function scopeForType(Builder $query, string $type): Builder
    {
        return $query->where('document_type', $type);
    }

    /**
     * Return the template that must be used by the real print action.
     *
     * Older workspaces may have a saved template without an explicit default.
     * In that case, use the most recently updated template instead of silently
     * falling back to the system defaults.
     *
     * $explicitId (مثلاً sale_template_id على معرض) يتجاوز الافتراضي العام لو موجود
     * وما زال من نفس $type — لو اتحذف القالب أو غيّر نوعه، يرجع لمنطق الافتراضي العادي
     * بصمت بدل ما يفشل.
     */
    public static function resolveForType(string $type, array $fallbackTypes = [], ?int $explicitId = null): ?self
    {
        if ($explicitId) {
            $explicit = static::forType($type)->whereKey($explicitId)->first();
            if ($explicit) {
                return $explicit;
            }
        }

        $template = static::forType($type)
            ->orderByDesc('is_default')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if ($template || $fallbackTypes === []) {
            return $template;
        }

        return static::query()
            ->whereIn('document_type', $fallbackTypes)
            ->orderByDesc('is_default')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();
    }
}
