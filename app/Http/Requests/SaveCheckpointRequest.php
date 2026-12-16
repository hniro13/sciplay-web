<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveCheckpointRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to log simulation checkpoints.
     */
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'checkpoint_code' => ['required', 'string', 'max:50'],
            'step' => ['nullable', 'integer', 'min:1', 'max:20'],
            'answer' => ['nullable', 'string', 'max:1000'],
            'is_correct' => ['required', 'boolean'],
            'hints_used' => ['required', 'integer', 'min:0', 'max:3'],
            'completed' => ['sometimes', 'boolean'],
            'simulation_completed' => ['sometimes', 'boolean'],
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
            'checkpoint_code.required' => 'Kod titik semak diperlukan.',
            'is_correct.required' => 'Status ketepatan jawapan titik semak diperlukan.',
            'hints_used.required' => 'Bilangan petunjuk yang digunakan diperlukan.',
            'hints_used.max' => 'Bilangan petunjuk maksimum bagi setiap titik semak ialah 3.',
        ];
    }
}
