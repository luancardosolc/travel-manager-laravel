<?php

namespace Tests\Unit;

use App\DTOs\TravelRequestDTO;
use App\Exceptions\BusinessRuleException;
use App\Models\TravelRequest;
use App\Models\User;
use App\Repositories\Contracts\TravelRequestRepositoryInterface;
use App\Services\TravelRequestService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * Unit tests for TravelRequestService business logic
 */
class TravelRequestServiceTest extends TestCase
{
    use RefreshDatabase;

    private TravelRequestService $service;
    private $mockRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mockRepository = Mockery::mock(TravelRequestRepositoryInterface::class);
        $this->service = new TravelRequestService($this->mockRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_create_travel_request_with_valid_data()
    {
        $user = User::factory()->create();
        $traveler = User::factory()->create();

        $dto = TravelRequestDTO::fromRequest([
            'user_id' => $user->id,
            'traveler_id' => $traveler->id,
            'requester_name' => $user->name,
            'traveler_name' => $traveler->name,
            'destination' => 'New York',
            'departure_date' => Carbon::now()->addDays(7)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
            'purpose' => 'Business meeting',
        ]);

        $expectedRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'traveler_id' => $traveler->id,
            'destination' => 'New York',
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->mockRepository
            ->shouldReceive('getByUserId')
            ->with($user->id)
            ->once()
            ->andReturn(new \Illuminate\Database\Eloquent\Collection([]));

        $this->mockRepository
            ->shouldReceive('create')
            ->once()
            ->andReturn($expectedRequest);

        $result = $this->service->createTravelRequest($dto, $user->id);

        $this->assertInstanceOf(TravelRequest::class, $result);
        $this->assertEquals('New York', $result->destination);
    }

    public function test_create_travel_request_fails_with_past_departure_date()
    {
        $user = User::factory()->create();

        $dto = TravelRequestDTO::fromRequest([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Paris',
            'departure_date' => Carbon::yesterday()->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(3)->format('Y-m-d'),
        ]);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Departure date cannot be in the past');

        $this->service->createTravelRequest($dto, $user->id);
    }

    public function test_create_travel_request_fails_with_return_before_departure()
    {
        $user = User::factory()->create();

        $dto = TravelRequestDTO::fromRequest([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'London',
            'departure_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(8)->format('Y-m-d'),
        ]);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Return date must be after departure date');

        $this->service->createTravelRequest($dto, $user->id);
    }

    public function test_create_travel_request_fails_with_too_long_duration()
    {
        $user = User::factory()->create();

        $dto = TravelRequestDTO::fromRequest([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Tokyo',
            'departure_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(400)->format('Y-m-d'),
        ]);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Travel duration cannot exceed 365 days');

        $this->service->createTravelRequest($dto, $user->id);
    }

    public function test_create_travel_request_fails_with_insufficient_advance_notice()
    {
        $user = User::factory()->create();

        $dto = TravelRequestDTO::fromRequest([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Berlin',
            'departure_date' => Carbon::now()->addDays(2)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(5)->format('Y-m-d'),
        ]);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Travel requests must be submitted at least 3 days in advance');

        $this->service->createTravelRequest($dto, $user->id);
    }

    public function test_create_travel_request_fails_with_conflicting_dates()
    {
        $user = User::factory()->create();

        $existingRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'departure_date' => Carbon::now()->addDays(8)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(12)->format('Y-m-d'),
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        $dto = TravelRequestDTO::fromRequest([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Madrid',
            'departure_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(14)->format('Y-m-d'),
        ]);

        $this->mockRepository
            ->shouldReceive('getByUserId')
            ->with($user->id)
            ->once()
            ->andReturn(new \Illuminate\Database\Eloquent\Collection([$existingRequest]));

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Travel dates conflict with existing request');

        $this->service->createTravelRequest($dto, $user->id);
    }

    public function test_update_travel_request_success()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $updateData = [
            'destination' => 'Updated Destination',
            'departure_date' => Carbon::now()->addDays(15)->format('Y-m-d'),
            'return_date' => Carbon::now()->addDays(18)->format('Y-m-d'),
        ];

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $this->mockRepository
            ->shouldReceive('getByUserId')
            ->with($user->id)
            ->once()
            ->andReturn(new \Illuminate\Database\Eloquent\Collection([]));

        $this->mockRepository
            ->shouldReceive('update')
            ->with($travelRequest, $updateData)
            ->once()
            ->andReturn($travelRequest);

        $result = $this->service->updateTravelRequest($travelRequest->id, $updateData, $user->id);

        $this->assertInstanceOf(TravelRequest::class, $result);
    }

    public function test_update_travel_request_fails_when_not_requested_status()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Cannot modify a travel request that is not in requested status');

        $this->service->updateTravelRequest($travelRequest->id, ['destination' => 'New Place'], $user->id);
    }

    public function test_update_travel_request_fails_when_user_not_owner()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $otherUser->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('You can only modify travel requests you created');

        $this->service->updateTravelRequest($travelRequest->id, ['destination' => 'New Place'], $user->id);
    }

    public function test_update_status_to_approved_success()
    {
        $user = User::factory()->create();
        $approver = User::factory()->create(['role' => User::ROLE_APPROVER]);
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $this->mockRepository
            ->shouldReceive('update')
            ->once()
            ->andReturn($travelRequest);

        $result = $this->service->updateStatus($travelRequest->id, TravelRequest::STATUS_APPROVED, $approver, 'Approved for business meeting');

        $this->assertInstanceOf(TravelRequest::class, $result);
    }

    public function test_update_status_fails_when_user_not_approver()
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $travelRequest = TravelRequest::factory()->create([
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('User is not authorized to approve requests');

        $this->service->updateStatus($travelRequest->id, TravelRequest::STATUS_APPROVED, $user);
    }

    public function test_cancel_travel_request_requested_status_success()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->twice()
            ->andReturn($travelRequest);

        $this->mockRepository
            ->shouldReceive('update')
            ->once()
            ->andReturn($travelRequest);

        $result = $this->service->cancelTravelRequest($travelRequest->id, $user, 'Change of plans');

        $this->assertInstanceOf(TravelRequest::class, $result);
    }

    public function test_cancel_travel_request_approved_emergency_without_reason_fails()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => TravelRequest::STATUS_APPROVED,
            'departure_date' => Carbon::now()->addDay()->format('Y-m-d'),
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Emergency cancellation only: This travel request is within 2 days of departure');

        $this->service->cancelTravelRequest($travelRequest->id, $user);
    }

    public function test_cancel_travel_request_approved_emergency_with_reason_success()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => TravelRequest::STATUS_APPROVED,
            'departure_date' => Carbon::now()->addDay()->format('Y-m-d'),
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->twice()
            ->andReturn($travelRequest);

        $this->mockRepository
            ->shouldReceive('update')
            ->once()
            ->andReturn($travelRequest);

        $result = $this->service->cancelTravelRequest($travelRequest->id, $user, 'Family emergency');

        $this->assertInstanceOf(TravelRequest::class, $result);
    }

    public function test_cancel_travel_request_unauthorized_user_fails()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $otherUser->id,
            'traveler_id' => $otherUser->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('You are not authorized to cancel this request');

        $this->service->cancelTravelRequest($travelRequest->id, $user);
    }

    public function test_traveler_can_cancel_their_own_travel_request()
    {
        $requester = User::factory()->create();
        $traveler = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->twice()
            ->andReturn($travelRequest);

        $this->mockRepository
            ->shouldReceive('update')
            ->once()
            ->andReturn($travelRequest);

        $result = $this->service->cancelTravelRequest($travelRequest->id, $traveler, 'Cannot travel');

        $this->assertInstanceOf(TravelRequest::class, $result);
    }

    public function test_get_travel_request_by_requester()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $result = $this->service->getTravelRequest($travelRequest->id, $user->id);

        $this->assertInstanceOf(TravelRequest::class, $result);
        $this->assertEquals($travelRequest->id, $result->id);
    }

    public function test_get_travel_request_by_traveler()
    {
        $requester = User::factory()->create();
        $traveler = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $result = $this->service->getTravelRequest($travelRequest->id, $traveler->id);

        $this->assertInstanceOf(TravelRequest::class, $result);
        $this->assertEquals($travelRequest->id, $result->id);
    }

    public function test_get_travel_request_unauthorized_user_fails()
    {
        $requester = User::factory()->create();
        $traveler = User::factory()->create();
        $unauthorizedUser = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('You are not authorized to view this request');

        $this->service->getTravelRequest($travelRequest->id, $unauthorizedUser->id);
    }

    public function test_delete_travel_request_success()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $this->mockRepository
            ->shouldReceive('delete')
            ->with($travelRequest)
            ->once()
            ->andReturn(true);

        $result = $this->service->deleteTravelRequest($travelRequest->id, $user->id);

        $this->assertTrue($result);
    }

    public function test_delete_approved_travel_request_fails()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        $this->mockRepository
            ->shouldReceive('findById')
            ->with($travelRequest->id)
            ->once()
            ->andReturn($travelRequest);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Cannot delete an approved travel request');

        $this->service->deleteTravelRequest($travelRequest->id, $user->id);
    }
}