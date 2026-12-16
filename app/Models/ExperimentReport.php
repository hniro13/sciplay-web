<?php

namespace App\Models;

use Database\Factories\ExperimentReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'attempt_id',
    'hypothesis',
    'var_manipulated',
    'var_responding',
    'var_fixed',
    'conclusion',
    'answers_json',
    'suggested_tp',
    'confirmed_tp',
])]
class ExperimentReport extends Model
{
    /** @use HasFactory<ExperimentReportFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answers_json' => 'array',
            'suggested_tp' => 'integer',
            'confirmed_tp' => 'integer',
        ];
    }

    /**
     * Get the attempt that owns this report.
     *
     * @return BelongsTo<ExperimentAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExperimentAttempt::class, 'attempt_id');
    }
}
