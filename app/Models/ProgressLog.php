<?php

namespace App\Models;

use Database\Factories\ProgressLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressLog extends Model
{
    /** @use HasFactory<ProgressLogFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'research_item_id',
        'user_id',
        'log_date',
        'hours',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'hours' => 'decimal:2',
        ];
    }

    public function researchItem(): BelongsTo
    {
        return $this->belongsTo(ResearchItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
