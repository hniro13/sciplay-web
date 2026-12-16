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
}
