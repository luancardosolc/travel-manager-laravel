<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTravelRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'destination' => 'required|string|max:255',
            'departure_date' => 'required|date|after:+2 days',
            'return_date' => 'required|date|after:departure_date',
            'traveler_id' => 'sometimes|integer|exists:users,id',
            'purpose' => 'sometimes|string|max:1000',
            'notes' => 'sometimes|string|max:1000',
            'estimated_cost' => 'sometimes|numeric|min:0|max:999999.99',
            'accommodation_preference' => 'sometimes|string|max:255',
            'transport_preference' => 'sometimes|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'destination.required' => 'Destination is required',
            'destination.max' => 'Destination cannot exceed 255 characters',
            'departure_date.required' => 'Departure date is required',
            'departure_date.date' => 'Departure date must be a valid date',
            'departure_date.after' => 'Travel requests must be submitted at least 3 days in advance',
            'return_date.required' => 'Return date is required',
            'return_date.date' => 'Return date must be a valid date',
            'return_date.after' => 'Return date must be after departure date',
            'traveler_id.integer' => 'Traveler ID must be a valid user ID',
            'traveler_id.exists' => 'The selected traveler does not exist',
            'purpose.max' => 'Purpose cannot exceed 1000 characters',
            'notes.max' => 'Notes cannot exceed 1000 characters',
            'estimated_cost.numeric' => 'Estimated cost must be a number',
            'estimated_cost.min' => 'Estimated cost cannot be negative',
            'estimated_cost.max' => 'Estimated cost cannot exceed 999,999.99',
            'accommodation_preference.max' => 'Accommodation preference cannot exceed 255 characters',
            'transport_preference.max' => 'Transport preference cannot exceed 255 characters',
        ];
    }

    public function attributes(): array
    {
        return [
            'departure_date' => 'departure date',
            'return_date' => 'return date',
            'traveler_id' => 'traveler',
            'estimated_cost' => 'estimated cost',
            'accommodation_preference' => 'accommodation preference',
            'transport_preference' => 'transport preference',
        ];
    }
}
