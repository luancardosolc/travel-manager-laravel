<?php

namespace Tests\Feature;

use App\Models\TravelRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TravelManagerRequirementsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private User $approver;
    private User $traveler;
    private string $userToken;
    private string $approverToken;
    private string $travelerToken;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->user = User::factory()->create(['role' => User::ROLE_USER, 'name' => 'John Requester']);
        $this->approver = User::factory()->create(['role' => User::ROLE_APPROVER, 'name' => 'Bob Approver']);
        $this->traveler = User::factory()->create(['role' => User::ROLE_USER, 'name' => 'Jane Traveler']);

        $this->userToken = $this->user->createToken('test')->plainTextToken;
        $this->approverToken = $this->approver->createToken('test')->plainTextToken;
        $this->travelerToken = $this->traveler->createToken('test')->plainTextToken;
    }

    public function test_requirement_1_create_travel_request_with_all_fields()
    {
        $travelData = [
            'destination' => 'São Paulo',
            'departure_date' => Carbon::now()->addDays(15)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(18)->format('Y-m-d'),
            'purpose' => 'Business meeting with client',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->postJson('/api/v1/travel-requests', $travelData);

        $response->assertStatus(201);
        $request = $response->json('data');

        $this->assertNotNull($request['id']);
        $this->assertEquals($this->user->id, $request['user_id']);
        $this->assertEquals($this->user->name, $request['requester_name']);
        $this->assertEquals('São Paulo', $request['destination']);
        $this->assertEquals(TravelRequest::STATUS_REQUESTED, $request['status']);
        $this->assertNotNull($request['request_number']);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $request['id'],
            'user_id' => $this->user->id,
            'destination' => 'São Paulo',
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);
    }


    public function test_requirement_3_query_travel_request_by_id()
    {
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->traveler->id,
            'destination' => 'Brasília',
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson("/api/v1/travel-requests/{$travelRequest->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $travelRequest->id,
                    'user_id' => $this->user->id,
                    'traveler_id' => $this->traveler->id,
                    'destination' => 'Brasília',
                    'status' => TravelRequest::STATUS_APPROVED,
                ]
            ]);
    }

    public function test_requirement_4_list_all_travel_requests_with_status_filter()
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
            ->getJson('/api/v1/travel-requests');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(2, $data);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/v1/travel-requests?status=requested');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals(TravelRequest::STATUS_REQUESTED, $data[0]['status']);
    }

    public function test_requirement_5_cancel_approved_travel_request_with_business_rules()
    {
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'status' => TravelRequest::STATUS_APPROVED,
            'departure_date' => Carbon::now()->addDays(10),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->patchJson("/api/v1/travel-requests/{$travelRequest->id}/cancel", [
                'reason' => 'Plans changed',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $travelRequest->id,
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);
    }

    public function test_requirement_6_filter_by_period_and_destination()
    {
        $nyRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'destination' => 'New York',
            'departure_date' => Carbon::now()->addDays(10),
            'return_date' => Carbon::now()->addDays(13),
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'destination' => 'Paris',
            'departure_date' => Carbon::now()->addDays(20),
            'return_date' => Carbon::now()->addDays(25),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/v1/travel-requests?destination=New York');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($nyRequest->id, $data[0]['id']);

        $fromDate = Carbon::now()->addDays(8)->format('Y-m-d');
        $toDate = Carbon::now()->addDays(15)->format('Y-m-d');

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson("/api/v1/travel-requests?departure_date_from={$fromDate}&departure_date_to={$toDate}");

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($nyRequest->id, $data[0]['id']);
    }

    public function test_requirement_7_notification_for_approval_and_cancellation()
    {
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->traveler->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->approverToken)
            ->patchJson("/api/v1/travel-requests/{$travelRequest->id}/approve", [
                'notes' => 'Approved for business meeting',
            ]);

        $response->assertStatus(200);

        Queue::assertPushed(\App\Jobs\SendTravelRequestNotificationJob::class);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->patchJson("/api/v1/travel-requests/{$travelRequest->id}/cancel", [
                'reason' => 'Meeting cancelled',
            ]);

        $response->assertStatus(200);

        Queue::assertPushed(\App\Jobs\SendTravelRequestNotificationJob::class, 2);
    }

    public function test_requirement_8_user_relationship_authorization()
    {
        $userRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
        ]);

        $otherUserRequest = TravelRequest::factory()->create([
            'user_id' => $this->traveler->id,
            'traveler_id' => $this->traveler->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson('/api/v1/travel-requests');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals($userRequest->id, $data[0]['id']);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->getJson("/api/v1/travel-requests/{$otherUserRequest->id}");

        $response->assertStatus(422);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->patchJson("/api/v1/travel-requests/{$otherUserRequest->id}", [
                'destination' => 'Updated destination',
            ]);

        $response->assertStatus(422);
    }

    public function test_create_travel_request_for_another_user()
    {
        $travelData = [
            'destination' => 'Rio de Janeiro',
            'departure_date' => Carbon::now()->addDays(20)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(23)->format('Y-m-d'),
            'traveler_id' => $this->traveler->id,
            'purpose' => 'Conference attendance',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->postJson('/api/v1/travel-requests', $travelData);

        $response->assertStatus(201);
        $request = $response->json('data');

        $this->assertEquals($this->user->id, $request['user_id']);
        $this->assertEquals($this->traveler->id, $request['traveler_id']);
        $this->assertEquals($this->user->name, $request['requester_name']);
        $this->assertEquals($this->traveler->name, $request['traveler_name']);
    }

    public function test_traveler_can_cancel_request_created_for_them()
    {
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->traveler->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->travelerToken)
            ->patchJson("/api/v1/travel-requests/{$travelRequest->id}/cancel", [
                'reason' => 'Personal conflict',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $travelRequest->id,
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);
    }

    public function test_emergency_cancellation_requires_detailed_reason()
    {
        $emergencyRequest = TravelRequest::factory()->create([
            'user_id' => $this->user->id,
            'traveler_id' => $this->user->id,
            'status' => TravelRequest::STATUS_APPROVED,
            'departure_date' => Carbon::now()->addHours(30),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->patchJson("/api/v1/travel-requests/{$emergencyRequest->id}/cancel");

        $response->assertStatus(422);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->userToken)
            ->patchJson("/api/v1/travel-requests/{$emergencyRequest->id}/cancel", [
                'reason' => 'Family emergency - urgent situation requiring immediate attention',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $emergencyRequest->id,
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);
    }
}