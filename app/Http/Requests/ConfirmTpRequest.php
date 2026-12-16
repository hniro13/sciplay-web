<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmTpRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to confirm or adjust a student's TP.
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
            'confirmed_tp' => ['required', 'integer', 'between:1,6'],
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
            'confirmed_tp.required' => 'Sila pilih Tahap Penguasaan (TP 1 hingga TP 6).',
            'confirmed_tp.integer' => 'Nilai Tahap Penguasaan mestilah nombor bulat antara 1 hingga 6.',
            'confirmed_tp.between' => 'Tahap Penguasaan mestilah antara TP 1 hingga TP 6.',
        ];
    }
}
