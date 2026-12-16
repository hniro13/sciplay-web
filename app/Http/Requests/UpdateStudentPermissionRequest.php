<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStudentPermissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to update student permissions.
     */
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'ai_access' => ['sometimes', 'boolean'],
            'modul1_enabled' => ['sometimes', 'boolean'],
            'can_export_pdf' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Get custom Bahasa Melayu validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ai_access.boolean' => 'Nilai kebenaran akses AI tidak sah.',
            'modul1_enabled.boolean' => 'Nilai kebenaran Modul 1 tidak sah.',
            'can_export_pdf.boolean' => 'Nilai kebenaran eksport PDF tidak sah.',
            'is_active.boolean' => 'Nilai status aktif akaun tidak sah.',
        ];
    }
}
