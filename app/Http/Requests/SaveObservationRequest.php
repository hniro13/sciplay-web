<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveObservationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to save simulation observations.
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
            'observation_data' => ['required', 'array', 'min:1'],
            'merge' => ['sometimes', 'boolean'],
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
            'observation_data.required' => 'Data pemerhatian diperlukan untuk disimpan.',
            'observation_data.array' => 'Format data pemerhatian mestilah dalam bentuk tatasusunan (JSON).',
            'observation_data.min' => 'Sila masukkan sekurang-kurangnya satu rekod pemerhatian.',
        ];
    }
}
