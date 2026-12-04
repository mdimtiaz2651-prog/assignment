<?php

namespace App\Models;

use Database\Factories\ResearchItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResearchItem extends Model
{
    /** @use HasFactory<ResearchItemFactory> */
    use HasFactory;

    public const TYPES = ['reading', 'experiment', 'writing'];

    public const STATUSES = ['planned', 'in_progress', 'blocked', 'done'];

    public const PRIORITIES = ['low', 'medium', 'high'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'researcher_id',
        'created_by',
        'title',
        'description',
        'type',
        'status',
        'priority',
        'due_date',
        'blocked_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }

    public function researcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'researcher_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function progressLogs(): HasMany
    {
        return $this->hasMany(ProgressLog::class);
    }

    public function papers(): BelongsToMany
    {
        return $this->belongsToMany(Paper::class)->withTimestamps();
    }

    /**
     * Restrict the query to the rows the given user is allowed to see.
     *
     * A supervisor reaches an item through users.supervisor_id (transitive),
     * never through a column on research_items itself.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSupervisor()) {
            return $query->whereHas('researcher', function (Builder $researcher) use ($user) {
                $researcher->where('supervisor_id', $user->getKey());
            });
        }

        return $query->where('researcher_id', $user->getKey());
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->where('status', '!=', 'done')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString());
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query
            ->where('status', '!=', 'done')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', now()->toDateString());
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'done'
            && $this->due_date !== null
            && $this->due_date->lt(now()->startOfDay());
    }
}
