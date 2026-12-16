<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EvaluateSimulationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to evaluate a circuit simulation.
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
            'circuit_type' => ['required', 'in:series,parallel'],
            'dry_cells' => ['required', 'integer', 'between:1,3'],
            'bulbs' => ['required', 'integer', 'between:1,3'],
            'main_switch_closed' => ['required', 'boolean'],
            'branch_switches' => ['sometimes', 'array', 'max:3'],
            'branch_switches.*' => ['boolean'],
            'short_circuit' => ['sometimes', 'boolean'],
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
            'circuit_type.in' => 'Jenis litar mestilah bersiri (series) atau selari (parallel).',
            'dry_cells.between' => 'Bilangan sel kering mestilah antara 1 hingga 3.',
            'bulbs.between' => 'Bilangan mentol mestilah antara 1 hingga 3.',
        ];
    }
}
