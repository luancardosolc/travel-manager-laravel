<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TravelRequestFilterFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    #[Test]
    public function it_returns_validation_error_for_invalid_status()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/travel-requests?status=invalid_status');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    #[Test]
    public function it_returns_validation_error_for_invalid_date_format()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/travel-requests?departure_date_from=15/01/2024');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['departure_date_from']);
    }


    #[Test]
    public function it_accepts_valid_filter_parameters()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/travel-requests?' . http_build_query([
                'status' => 'approved',
                'destination' => 'Paris',
                'departure_date_from' => '2024-01-01',
                'departure_date_to' => '2024-12-31',
                'per_page' => 20
            ]));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                    'from',
                    'to'
                ]
            ]);
    }

    #[Test]
    public function it_returns_empty_results_when_no_travel_requests_exist()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/travel-requests');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [],
                'meta' => [
                    'total' => 0,
                    'per_page' => 15
                ]
            ]);
    }

    #[Test]
    public function it_requires_authentication()
    {
        $response = $this->getJson('/api/v1/travel-requests');

        $response->assertStatus(401);
    }

}
