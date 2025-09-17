<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterTravelRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization is handled in the controller
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'sometimes',
                'string',
                Rule::in(['requested', 'approved', 'cancelled'])
            ],
            'destination' => [
                'sometimes',
                'string',
                'max:255',
                'regex:/^[a-zA-ZÀ-ÿ\s\-\'\.]+$/u' // Allow letters, spaces, hyphens, apostrophes, dots
            ],
            'departure_date_from' => [
                'sometimes',
                'date',
                'date_format:Y-m-d',
                'before_or_equal:departure_date_to'
            ],
            'departure_date_to' => [
                'sometimes',
                'date',
                'date_format:Y-m-d',
                'after_or_equal:departure_date_from'
            ],
            'return_date_from' => [
                'sometimes',
                'date',
                'date_format:Y-m-d',
                'before_or_equal:return_date_to'
            ],
            'return_date_to' => [
                'sometimes',
                'date',
                'date_format:Y-m-d',
                'after_or_equal:return_date_from'
            ],
            'created_date_from' => [
                'sometimes',
                'date',
                'date_format:Y-m-d',
                'before_or_equal:created_date_to'
            ],
            'created_date_to' => [
                'sometimes',
                'date',
                'date_format:Y-m-d',
                'after_or_equal:created_date_from'
            ],
            'user_id' => [
                'sometimes',
                'integer',
                'exists:users,id'
            ],
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100'
            ]
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'O status deve ser: requested, approved ou cancelled.',
            'destination.regex' => 'O destino deve conter apenas letras, espaços, hífens, apóstrofos e pontos.',
            'departure_date_from.date' => 'A data de partida inicial deve ser uma data válida.',
            'departure_date_from.date_format' => 'A data de partida inicial deve estar no formato YYYY-MM-DD.',
            'departure_date_from.before_or_equal' => 'A data de partida inicial deve ser anterior ou igual à data final.',
            'departure_date_to.date' => 'A data de partida final deve ser uma data válida.',
            'departure_date_to.date_format' => 'A data de partida final deve estar no formato YYYY-MM-DD.',
            'departure_date_to.after_or_equal' => 'A data de partida final deve ser posterior ou igual à data inicial.',
            'return_date_from.date' => 'A data de retorno inicial deve ser uma data válida.',
            'return_date_from.date_format' => 'A data de retorno inicial deve estar no formato YYYY-MM-DD.',
            'return_date_from.before_or_equal' => 'A data de retorno inicial deve ser anterior ou igual à data final.',
            'return_date_to.date' => 'A data de retorno final deve ser uma data válida.',
            'return_date_to.date_format' => 'A data de retorno final deve estar no formato YYYY-MM-DD.',
            'return_date_to.after_or_equal' => 'A data de retorno final deve ser posterior ou igual à data inicial.',
            'created_date_from.date' => 'A data de criação inicial deve ser uma data válida.',
            'created_date_from.date_format' => 'A data de criação inicial deve estar no formato YYYY-MM-DD.',
            'created_date_from.before_or_equal' => 'A data de criação inicial deve ser anterior ou igual à data final.',
            'created_date_to.date' => 'A data de criação final deve ser uma data válida.',
            'created_date_to.date_format' => 'A data de criação final deve estar no formato YYYY-MM-DD.',
            'created_date_to.after_or_equal' => 'A data de criação final deve ser posterior ou igual à data inicial.',
            'user_id.exists' => 'O usuário especificado não existe.',
            'per_page.min' => 'O número de itens por página deve ser pelo menos 1.',
            'per_page.max' => 'O número de itens por página não pode exceder 100.'
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'status',
            'destination' => 'destino',
            'departure_date_from' => 'data de partida inicial',
            'departure_date_to' => 'data de partida final',
            'return_date_from' => 'data de retorno inicial',
            'return_date_to' => 'data de retorno final',
            'created_date_from' => 'data de criação inicial',
            'created_date_to' => 'data de criação final',
            'user_id' => 'ID do usuário',
            'per_page' => 'itens por página'
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Trim whitespace from destination
        if ($this->has('destination')) {
            $this->merge([
                'destination' => trim($this->input('destination'))
            ]);
        }

        // Ensure per_page is within limits
        if ($this->has('per_page')) {
            $perPage = (int) $this->input('per_page');
            $this->merge([
                'per_page' => max(1, min(100, $perPage))
            ]);
        }
    }

    /**
     * Get the validated filters array.
     *
     * @return array<string, mixed>
     */
    public function getValidatedFilters(): array
    {
        $validated = $this->validated();
        
        // Remove per_page from filters as it's handled separately
        unset($validated['per_page']);
        
        // Remove empty values to avoid unnecessary database conditions
        return array_filter($validated, function ($value) {
            return $value !== null && $value !== '';
        });
    }
}
