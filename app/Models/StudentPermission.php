<?php

namespace App\Models;

use Database\Factories\StudentPermissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'ai_access', 'modul1_enabled', 'can_export_pdf'])]
class StudentPermission extends Model
{
    /** @use HasFactory<StudentPermissionFactory> */
    use HasFactory;

    /**
     * Default attribute values matching database column defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'ai_access' => true,
        'modul1_enabled' => true,
        'can_export_pdf' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ai_access' => 'boolean',
            'modul1_enabled' => 'boolean',
            'can_export_pdf' => 'boolean',
        ];
    }

    /**
     * Get the student user that owns these permissions.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
