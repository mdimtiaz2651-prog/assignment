<?php

namespace App\Models;

use Database\Factories\PaperFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Paper extends Model
{
    /** @use HasFactory<PaperFactory> */
    use HasFactory;

    public const READING_STATUSES = ['to_read', 'reading', 'read'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'authors',
        'year',
        'venue',
        'doi',
        'url',
        'reading_status',
        'added_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
        ];
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function researchItems(): BelongsToMany
    {
        return $this->belongsToMany(ResearchItem::class)->withTimestamps();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where('added_by', $user->getKey());
    }
}
