<?php

namespace App\Models;

use Database\Factories\ExperimentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'title', 'sp_code', 'template_type', 'intro_notes', 'experiment_notes', 'steps_json'])]
class Experiment extends Model
{
    /** @use HasFactory<ExperimentFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'steps_json' => 'array',
        ];
    }

    /**
     * Get all student attempts for this experiment.
     *
     * @return HasMany<ExperimentAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExperimentAttempt::class);
    }

    /**
     * Determine whether this experiment uses the short report template (E1.6).
     */
    public function isShortReport(): bool
    {
        return $this->template_type === 'short_report';
    }

    /**
     * Determine whether this experiment uses the full report template (E1.1–E1.5).
     */
    public function isFullReport(): bool
    {
        return $this->template_type === 'full_report';
    }

    /**
     * Return the structured simulation steps defined for this experiment.
     *
     * @return list<array<string, mixed>>
     */
    public function steps(): array
    {
        $steps = $this->steps_json['steps'] ?? [];

        return is_array($steps) ? array_values($steps) : [];
    }

    /**
     * Return all checkpoint codes defined in the experiment steps.
     *
     * @return list<string>
     */
    public function checkpointCodes(): array
    {
        $codes = [];

        foreach ($this->steps() as $step) {
            $code = $step['checkpoint']['code'] ?? null;

            if (is_string($code) && $code !== '') {
                $codes[] = $code;
            }
        }

        return $codes;
    }
}
