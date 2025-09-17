<?php

namespace Tests\Feature;

use App\Models\TravelRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Integration tests for Travel Request API endpoints
 */
class TravelRequestApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $approver;
    private User $admin;
    private string $userToken;
    private string $approverToken;
    private string $adminToken;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        // Create test users
        $this->user = User::factory()->create(['role' => User::ROLE_USER]);
        $this->approver = User::factory()->create(['role' => User::ROLE_APPROVER]);
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // Create tokens
        $this->userToken = $this->user->createToken('test')->plainTextToken;
        $this->approverToken = $this->approver->createToken('test')->plainTextToken;
        $this->adminToken = $this->admin->createToken('test')->plainTextToken;
    }

    public function test_user_can_create_travel_request_for_themselves()
    {
        $data = [
            'destination' => 'New York',
            'departure_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(13)->format('Y-m-d'),
            'purpose' => 'Business meeting',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->postJson('/api/v1/travel-requests', $data);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'user_id',
                    'traveler_id',
                    'requester_name',
                    'traveler_name',
                    'destination',
                    'departure_date',
                    'return_date',
                    'purpose',
                    'status',
                    'request_number',
                    'created_at',
                    'updated_at',
                ]
            ]);

        $responseData = $response->json('data');
        $this->assertEquals($this->user->id, $responseData['user_id']);
        $this->assertEquals($this->user->id, $responseData['traveler_id']);
        $this->assertEquals($this->user->name, $responseData['requester_name']);
        $this->assertEquals($this->user->name, $responseData['traveler_name']);
        $this->assertEquals('New York', $responseData['destination']);
        $this->assertEquals(TravelRequest::STATUS_REQUESTED, $responseData['status']);

        $this->assertDatabaseHas('travel_requests', [
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'destination' => 'New York',
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);
    }

    public function test_user_can_create_travel_request_for_another_user()
    {
        $traveler = User::factory()->create();

        $data = [
            'destination' => 'Paris',
            'departure_date' => Carbon::now()->addDays(15)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(18)->format('Y-m-d'),
            'traveler_id' => $traveler->id,
            'purpose' => 'Conference',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->postJson('/api/v1/travel-requests', $data);

        $response->assertStatus(201);

        $responseData = $response->json('data');
        $this->assertEquals($this->user->id, $responseData['user_id']);
        $this->assertEquals($traveler->id, $responseData['traveler_id']);
        $this->assertEquals($this->user->name, $responseData['requester_name']);
        $this->assertEquals($traveler->name, $responseData['traveler_name']);
    }


    public function test_create_travel_request_validation_errors()
    {
        $testCases = [
            // Missing destination
            [
                'data' => [
                    'departure_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
                    'return_date' => Carbon::now()->addDays(13)->format('Y-m-d'),
                ],
                'expectedField' => 'destination'
            ],
            // Past departure date
            [
                'data' => [
                    'destination' => 'Tokyo',
                    'departure_date' => Carbon::yesterday()->format('Y-m-d'),
                    'return_date' => Carbon::now()->addDays(3)->format('Y-m-d'),
                ],
                'expectedField' => 'departure_date'
            ],
            // Return date before departure
            [
                'data' => [
                    'destination' => 'Berlin',
                    'departure_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
                    'return_date' => Carbon::now()->addDays(8)->format('Y-m-d'),
                ],
                'expectedField' => 'return_date'
            ],
        ];

        foreach ($testCases as $testCase) {
            $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
                ->postJson('/api/v1/travel-requests', $testCase['data']);

            $response->assertStatus(422);
        }
    }


    public function test_user_can_see_requests_where_they_are_traveler()
    {
        $requester = User::factory()->create();

        // Create request where current user is the traveler
        TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $this->user->id,
        ]);

        // Create request where current user is the requester
        TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $requester->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/v1/travel-requests');

        $response->assertStatus(200);
        $this->assertEquals(2, count($response->json('data')));
    }

    public function test_approver_can_see_all_travel_requests()
    {
        // Create requests for different users
        TravelRequest::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
        ]);

        $otherUser = User::factory()->create();
        TravelRequest::factory()->count(3)->create([
            'user_id' => $otherUser->id,
            'traveler_id' => $otherUser->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->approverToken)
            ->getJson('/api/v1/travel-requests');

        $response->assertStatus(200);
        $this->assertEquals(5, count($response->json('data')));
    }

    public function test_user_can_get_specific_travel_request()
    {
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson("/api/v1/travel-requests/{$travelRequest->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $travelRequest->id,
                    'user_id' => $this->user->id,
                    'destination' => $travelRequest->destination,
                ]
            ]);
    }


    public function test_user_can_update_their_pending_travel_request()
    {
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'status' => TravelRequest::STATUS_REQUESTED,
            'destination' => 'Original Destination',
        ]);

        $updateData = [
            'destination' => 'Updated Destination',
            'departure_date' => Carbon::now()->addDays(20)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(23)->format('Y-m-d'),
            'purpose' => 'Updated purpose',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->putJson("/api/v1/travel-requests/{$travelRequest->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Travel request updated successfully',
                'data' => [
                    'destination' => 'Updated Destination',
                    'purpose' => 'Updated purpose',
                ]
            ]);
    }

    public function test_user_cannot_update_approved_travel_request()
    {
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        $updateData = [
            'destination' => 'Updated Destination',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->putJson("/api/v1/travel-requests/{$travelRequest->id}", $updateData);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_approver_can_approve_travel_request()
    {
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->approverToken)
            ->patchJson("/api/v1/travel-requests/{$travelRequest->id}/approve", [
                'notes' => 'Approved for business purposes',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Travel request approved successfully',
            ]);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $travelRequest->id,
            'status' => TravelRequest::STATUS_APPROVED,
            'approved_by' => $this->approver->id,
            'approval_notes' => 'Approved for business purposes',
        ]);
    }


    public function test_user_can_cancel_their_pending_travel_request()
    {
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->patchJson("/api/v1/travel-requests/{$travelRequest->id}/cancel", [
                'reason' => 'Change of plans',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Travel request cancelled successfully',
            ]);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $travelRequest->id,
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);
    }

    public function test_traveler_can_cancel_travel_request_created_for_them()
    {
        $requester = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $this->user->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->patchJson("/api/v1/travel-requests/{$travelRequest->id}/cancel", [
                'reason' => 'Cannot travel',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $travelRequest->id,
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);
    }


    public function test_user_can_delete_their_pending_travel_request()
    {
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->deleteJson("/api/v1/travel-requests/{$travelRequest->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Travel request deleted successfully',
            ]);

        $this->assertSoftDeleted('travel_requests', [
            'id' => $travelRequest->id,
        ]);
    }

    public function test_filtering_travel_requests_by_status()
    {
        TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/v1/travel-requests?status=requested');

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
    }

    public function test_filtering_travel_requests_by_destination()
    {
        TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'destination' => 'New York',
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'destination' => 'Paris',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/v1/travel-requests?destination=New York');

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
    }

    public function test_get_cancellation_policies()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/v1/travel-requests/cancellation-policies');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'rules' => [
                        'requested',
                        'approved' => [
                            'free_cancellation',
                            'flexible_cancellation',
                            'emergency_cancellation',
                        ]
                    ],
                    'authorization',
                    'market_basis',
                ]
            ]);
    }


    public function test_unauthenticated_requests_are_rejected()
    {
        $response = $this->getJson('/api/v1/travel-requests');
        $response->assertStatus(401);

        $response = $this->postJson('/api/v1/travel-requests', []);
        $response->assertStatus(401);
    }

    public function test_invalid_token_is_rejected()
    {
        $response = $this->withHeader('Authorization', 'Bearer invalid_token')
            ->getJson('/api/v1/travel-requests');

        $response->assertStatus(401);
    }
}