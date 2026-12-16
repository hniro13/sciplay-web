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
     * Determine whether this attempt's full workflow (including report) is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Determine whether this attempt belongs to the given user.
     */
    public function isOwnedBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->id;
    }

    /**
     * Determine whether the Laporan tab can be unlocked for this attempt.
     */
    public function canUnlockReport(?Experiment $experiment = null): bool
    {
        if ($this->isCompleted()) {
            return true;
        }

        $logs = $this->checkpoint_logs_json ?? [];

        if (($logs['simulation_completed'] ?? false) === true) {
            return true;
        }

        $experiment ??= $this->experiment;

        if ($experiment === null) {
            return false;
        }

        $requiredCodes = $experiment->checkpointCodes();

        if ($requiredCodes === []) {
            return false;
        }

        $checkpoints = is_array($logs['checkpoints'] ?? null) ? $logs['checkpoints'] : [];

        foreach ($requiredCodes as $code) {
            $entry = $checkpoints[$code] ?? null;

            if (! is_array($entry) || (($entry['completed'] ?? false) !== true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return the number of completed checkpoints logged for this attempt.
     */
    public function completedCheckpointsCount(): int
    {
        $checkpoints = $this->checkpoint_logs_json['checkpoints'] ?? [];

        if (! is_array($checkpoints)) {
            return 0;
        }

        $count = 0;

        foreach ($checkpoints as $entry) {
            if (is_array($entry) && (($entry['completed'] ?? false) === true)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Return the number of correctly answered checkpoints logged for this attempt.
     */
    public function correctCheckpointsCount(): int
    {
        $checkpoints = $this->checkpoint_logs_json['checkpoints'] ?? [];

        if (! is_array($checkpoints)) {
            return 0;
        }

        $count = 0;

        foreach ($checkpoints as $entry) {
            if (is_array($entry) && (($entry['is_correct'] ?? false) === true)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Return the total hints used across all checkpoints for this attempt.
     */
    public function totalHintsUsed(): int
    {
        $checkpoints = $this->checkpoint_logs_json['checkpoints'] ?? [];

        if (is_array($checkpoints) && $checkpoints !== []) {
            $total = 0;

            foreach ($checkpoints as $entry) {
                if (is_array($entry)) {
                    $total += max(0, (int) ($entry['hints_used'] ?? 0));
                }
            }

            return $total;
        }

        return max(0, (int) ($this->checkpoint_logs_json['total_hints_used'] ?? 0));
    }
}
