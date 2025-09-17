<?php

namespace App\DTOs;

class TravelRequestDTO
{
    public function __construct(
        public readonly int $userId,
        public readonly int $travelerId,
        public readonly string $requesterName,
        public readonly string $travelerName,
        public readonly string $destination,
        public readonly string $departureDate,
        public readonly string $returnDate,
        public readonly ?string $purpose = null,
        public readonly ?string $notes = null,
        public readonly ?float $estimatedCost = null,
        public readonly ?string $accommodationPreference = null,
        public readonly ?string $transportPreference = null,
        public readonly ?string $status = null,
    ) {}

    public static function fromRequest(array $data): self
    {
        return new self(
            userId: $data['user_id'],
            travelerId: $data['traveler_id'],
            requesterName: $data['requester_name'],
            travelerName: $data['traveler_name'],
            destination: $data['destination'],
            departureDate: $data['departure_date'],
            returnDate: $data['return_date'],
            purpose: $data['purpose'] ?? null,
            notes: $data['notes'] ?? null,
            estimatedCost: $data['estimated_cost'] ?? null,
            accommodationPreference: $data['accommodation_preference'] ?? null,
            transportPreference: $data['transport_preference'] ?? null,
            status: $data['status'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'traveler_id' => $this->travelerId,
            'requester_name' => $this->requesterName,
            'traveler_name' => $this->travelerName,
            'destination' => $this->destination,
            'departure_date' => $this->departureDate,
            'return_date' => $this->returnDate,
            'purpose' => $this->purpose,
            'notes' => $this->notes,
            'estimated_cost' => $this->estimatedCost,
            'accommodation_preference' => $this->accommodationPreference,
            'transport_preference' => $this->transportPreference,
            'status' => $this->status,
        ];
    }
}
