<?php

namespace App\Models;

use Database\Factories\ExperimentAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'experiment_id',
    'status',
    'observation_data_json',
    'checkpoint_logs_json',
    'started_at',
    'completed_at',
])]
class ExperimentAttempt extends Model
{
    /** @use HasFactory<ExperimentAttemptFactory> */
    use HasFactory;

    /**
     * Default attribute values matching database column defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'not_started',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'observation_data_json' => 'array',
            'checkpoint_logs_json' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Get the student user who owns this attempt.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the experiment for this attempt.
     *
     * @return BelongsTo<Experiment, $this>
     */
    public function experiment(): BelongsTo
    {
        return $this->belongsTo(Experiment::class);
    }

    /**
     * Get the report associated with this attempt.
     *
     * @return HasOne<ExperimentReport, $this>
     */
    public function report(): HasOne
    {
        return $this->hasOne(ExperimentReport::class, 'attempt_id');
    }

    /**
     * Determine whether this attempt's simulation is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
