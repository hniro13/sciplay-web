<?php

namespace App\Http\Requests;

use App\Models\Experiment;
use Illuminate\Foundation\Http\FormRequest;

class SubmitExperimentReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to submit an experiment report.
     */
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    /**
     * Get the validation rules that apply to the request based on template_type.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $experiment = Experiment::query()
            ->where('code', strtoupper((string) $this->route('code')))
            ->first();

        if ($experiment?->isShortReport()) {
            return [
                'hypothesis' => ['nullable', 'string', 'max:2000'],
                'var_manipulated' => ['nullable', 'string', 'max:255'],
                'var_responding' => ['nullable', 'string', 'max:255'],
                'var_fixed' => ['nullable', 'string', 'max:255'],
                'conclusion' => ['required', 'string', 'min:5', 'max:2000'],
                'answers_json' => ['required', 'array'],
                'answers_json.switch_table' => ['required', 'array', 'min:1'],
                'answers_json.kbat_answers' => ['required', 'array', 'min:1'],
            ];
        }

        return [
            'hypothesis' => ['required', 'string', 'min:5', 'max:2000'],
            'var_manipulated' => ['required', 'string', 'min:2', 'max:255'],
            'var_responding' => ['required', 'string', 'min:2', 'max:255'],
            'var_fixed' => ['required', 'string', 'min:2', 'max:255'],
            'conclusion' => ['required', 'string', 'min:5', 'max:2000'],
            'answers_json' => ['nullable', 'array'],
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
            'hypothesis.required' => 'Sila nyatakan hipotesis eksperimen.',
            'var_manipulated.required' => 'Sila nyatakan pemboleh ubah dimanipulasi.',
            'var_responding.required' => 'Sila nyatakan pemboleh ubah bergerak balas.',
            'var_fixed.required' => 'Sila nyatakan pemboleh ubah dimalarkan.',
            'conclusion.required' => 'Sila nyatakan kesimpulan atau inferens eksperimen.',
            'answers_json.required' => 'Sila lengkapkan jawapan jadual suis dan soalan KBAT.',
            'answers_json.switch_table.required' => 'Sila lengkapkan jadual pemerhatian suis dan mentol.',
            'answers_json.kbat_answers.required' => 'Sila jawab soalan litar pintas / KBAT.',
        ];
    }
}
