<?php

namespace Tests\Feature;

use App\Models\TravelRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Integration tests for user relationship and authorization requirements
 *
 * Tests the requirement: "Crie um relacionamento entre as ordens de viagem e o usuário
 * autenticado e faça com que cada usuário possa ver, editar e cadastrar apenas as suas
 * próprias ordens."
 */
class UserRelationshipAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $user1;
    private User $user2;
    private User $approver;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user1 = User::factory()->create(['role' => User::ROLE_USER]);
        $this->user2 = User::factory()->create(['role' => User::ROLE_USER]);
        $this->approver = User::factory()->create(['role' => User::ROLE_APPROVER]);
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_user_can_only_see_their_own_travel_requests_as_requester()
    {
        // Create travel requests for different users
        $user1Request = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user1->id,
        ]);

        $user2Request = TravelRequest::factory()->create([
            'user_id' => $this->user2->id,
            'traveler_id' => $this->user2->id,
        ]);

        $token1 = $this->user1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->getJson('/api/v1/travel-requests');

        $response->assertStatus(200);
        $requests = $response->json('data');

        $this->assertEquals(1, count($requests));
        $this->assertEquals($user1Request->id, $requests[0]['id']);
    }

    public function test_user_can_see_travel_requests_where_they_are_traveler()
    {
        // User1 creates a request for User2 to travel
        $requestForUser2 = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user2->id,
        ]);

        // User2 creates their own request
        $user2OwnRequest = TravelRequest::factory()->create([
            'user_id' => $this->user2->id,
            'traveler_id' => $this->user2->id,
        ]);

        $token2 = $this->user2->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token2)
            ->getJson('/api/v1/travel-requests');

        $response->assertStatus(200);
        $requests = $response->json('data');

        // User2 should see both requests (one as requester, one as traveler)
        $this->assertEquals(2, count($requests));

        $requestIds = array_column($requests, 'id');
        $this->assertContains($requestForUser2->id, $requestIds);
        $this->assertContains($user2OwnRequest->id, $requestIds);
    }


    public function test_user_can_view_specific_request_where_they_are_requester()
    {
        $user1Request = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user2->id,
        ]);

        $token1 = $this->user1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->getJson("/api/v1/travel-requests/{$user1Request->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user1Request->id,
                    'user_id' => $this->user1->id,
                    'traveler_id' => $this->user2->id,
                ]
            ]);
    }

    public function test_user_can_view_specific_request_where_they_are_traveler()
    {
        $requestForUser2 = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user2->id,
        ]);

        $token2 = $this->user2->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token2)
            ->getJson("/api/v1/travel-requests/{$requestForUser2->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $requestForUser2->id,
                    'user_id' => $this->user1->id,
                    'traveler_id' => $this->user2->id,
                ]
            ]);
    }


    public function test_user_can_edit_requests_they_created()
    {
        $user1Request = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user2->id,
            'status' => TravelRequest::STATUS_REQUESTED,
            'destination' => 'Original Destination',
        ]);

        $token1 = $this->user1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->putJson("/api/v1/travel-requests/{$user1Request->id}", [
                'destination' => 'Updated Destination',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'destination' => 'Updated Destination',
                ]
            ]);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $user1Request->id,
            'destination' => 'Updated Destination',
        ]);
    }

    public function test_user_can_delete_requests_they_created()
    {
        $user1Request = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user2->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $token1 = $this->user1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->deleteJson("/api/v1/travel-requests/{$user1Request->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertSoftDeleted('travel_requests', [
            'id' => $user1Request->id,
        ]);
    }


    public function test_requester_can_cancel_their_request()
    {
        $user1Request = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user2->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $token1 = $this->user1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->patchJson("/api/v1/travel-requests/{$user1Request->id}/cancel", [
                'reason' => 'Plans changed',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $user1Request->id,
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);
    }

    public function test_traveler_can_cancel_request_created_for_them()
    {
        $requestForUser2 = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user2->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $token2 = $this->user2->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token2)
            ->patchJson("/api/v1/travel-requests/{$requestForUser2->id}/cancel", [
                'reason' => 'Cannot travel',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $requestForUser2->id,
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);
    }


    public function test_approver_can_see_all_requests()
    {
        TravelRequest::factory()->create(['user_id' => $this->user1->id, 'traveler_id' => $this->user1->id]);
        TravelRequest::factory()->create(['user_id' => $this->user2->id, 'traveler_id' => $this->user2->id]);

        $approverToken = $this->approver->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $approverToken)
            ->getJson('/api/v1/travel-requests');

        $response->assertStatus(200);
        $requests = $response->json('data');

        $this->assertEquals(2, count($requests));
    }

    public function test_admin_can_see_all_requests()
    {
        TravelRequest::factory()->create(['user_id' => $this->user1->id, 'traveler_id' => $this->user1->id]);
        TravelRequest::factory()->create(['user_id' => $this->user2->id, 'traveler_id' => $this->user2->id]);

        $adminToken = $this->admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->getJson('/api/v1/travel-requests');

        $response->assertStatus(200);
        $requests = $response->json('data');

        $this->assertEquals(2, count($requests));
    }

    public function test_approver_can_view_any_specific_request()
    {
        $user1Request = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user1->id,
        ]);

        $approverToken = $this->approver->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $approverToken)
            ->getJson("/api/v1/travel-requests/{$user1Request->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user1Request->id,
                ]
            ]);
    }

    public function test_admin_can_edit_any_request()
    {
        $user1Request = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user1->id,
            'status' => TravelRequest::STATUS_REQUESTED,
            'destination' => 'Original',
        ]);

        $adminToken = $this->admin->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->putJson("/api/v1/travel-requests/{$user1Request->id}", [
                'destination' => 'Admin Updated',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'destination' => 'Admin Updated',
                ]
            ]);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $user1Request->id,
            'destination' => 'Admin Updated',
        ]);
    }

    public function test_approver_can_cancel_any_request()
    {
        $user1Request = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user1->id,
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        $approverToken = $this->approver->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $approverToken)
            ->patchJson("/api/v1/travel-requests/{$user1Request->id}/cancel", [
                'reason' => 'Cancelled by approver',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('travel_requests', [
            'id' => $user1Request->id,
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);
    }



    public function test_user_can_create_request_for_any_valid_traveler()
    {
        $traveler = User::factory()->create();

        $data = [
            'destination' => 'Business Trip',
            'departure_date' => now()->addDays(10)->format('Y-m-d'),
            'return_date' => now()->addDays(13)->format('Y-m-d'),
            'traveler_id' => $traveler->id,
            'purpose' => 'Conference',
        ];

        $token1 = $this->user1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->postJson('/api/v1/travel-requests', $data);

        $response->assertStatus(201);

        $this->assertDatabaseHas('travel_requests', [
            'user_id' => $this->user1->id,
            'traveler_id' => $traveler->id,
            'requester_name' => $this->user1->name,
            'traveler_name' => $traveler->name,
        ]);
    }

    public function test_relationship_integrity_between_users_and_travel_requests()
    {
        $requester = User::factory()->create(['name' => 'Requester']);
        $traveler = User::factory()->create(['name' => 'Traveler']);
        $approver = User::factory()->create(['name' => 'Approver', 'role' => User::ROLE_APPROVER]);

        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
            'requester_name' => $requester->name,
            'traveler_name' => $traveler->name,
            'status' => TravelRequest::STATUS_APPROVED,
            'approved_by' => $approver->id,
        ]);

        // Test all relationships work correctly
        $this->assertEquals($requester->id, $travelRequest->user->id);
        $this->assertEquals($traveler->id, $travelRequest->traveler->id);
        $this->assertEquals($approver->id, $travelRequest->approver->id);

        // Test reverse relationships
        $this->assertTrue($requester->travelRequests->contains($travelRequest));
        $this->assertTrue($requester->requestedTravels->contains($travelRequest));
        $this->assertTrue($traveler->travelsAsTraveler->contains($travelRequest));
        $this->assertTrue($approver->approvedRequests->contains($travelRequest));
    }
}