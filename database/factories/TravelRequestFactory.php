<?php

namespace Database\Factories;

use App\Models\TravelRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TravelRequest>
 */
class TravelRequestFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TravelRequest::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $departureDate = $this->faker->dateTimeBetween('+1 week', '+3 months');
        $returnDate = $this->faker->dateTimeBetween($departureDate, $departureDate->modify('+1 week'));

        return [
            'request_number' => 'TR-' . $this->faker->unique()->numerify('######'),
            'user_id' => User::factory(),
            'traveler_id' => User::factory(), // Set to a valid user
            'requester_name' => $this->faker->name(),
            'traveler_name' => $this->faker->name(),
            'destination' => $this->faker->city(),
            'departure_date' => $departureDate->format('Y-m-d'),
            'return_date' => $returnDate->format('Y-m-d'),
            'purpose' => $this->faker->sentence(),
            'status' => $this->faker->randomElement([
                TravelRequest::STATUS_REQUESTED,
                TravelRequest::STATUS_APPROVED,
                TravelRequest::STATUS_CANCELLED
            ]),
            'approved_by' => null,
            'approved_at' => null,
            'approval_notes' => null,
        ];
    }

    /**
     * Indicate that the travel request is requested.
     */
    public function requested(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TravelRequest::STATUS_REQUESTED,
            'approved_by' => null,
            'approved_at' => null,
            'approval_notes' => null,
        ]);
    }

    /**
     * Indicate that the travel request is approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TravelRequest::STATUS_APPROVED,
            'approved_by' => User::factory(),
            'approved_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'approval_notes' => $this->faker->optional()->sentence(),
        ]);
    }

    /**
     * Indicate that the travel request is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TravelRequest::STATUS_CANCELLED,
            'approved_by' => null,
            'approved_at' => null,
            'approval_notes' => null,
        ]);
    }

    /**
     * Set a specific destination.
     */
    public function destination(string $destination): static
    {
        return $this->state(fn (array $attributes) => [
            'destination' => $destination,
        ]);
    }

    /**
     * Set specific travel dates.
     */
    public function dates(string $departureDate, string $returnDate): static
    {
        return $this->state(fn (array $attributes) => [
            'departure_date' => $departureDate,
            'return_date' => $returnDate,
        ]);
    }

    /**
     * Set a specific user as both requester and traveler.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
        ]);
    }

    /**
     * Set different requester and traveler.
     */
    public function forUserAndTraveler(User $requester, User $traveler): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
            'requester_name' => $requester->name,
            'traveler_name' => $traveler->name,
        ]);
    }
}
