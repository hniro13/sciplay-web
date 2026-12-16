<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RequestHintRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to request a simulation hint.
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
            'level' => ['required', 'integer', 'between:1,3'],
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
            'checkpoint_code.required' => 'Kod titik semak diperlukan untuk mendapatkan petunjuk.',
            'level.between' => 'Tahap petunjuk mestilah antara 1 hingga 3.',
        ];
    }
}
