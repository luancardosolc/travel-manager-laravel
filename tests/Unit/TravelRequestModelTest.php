<?php

namespace Tests\Unit;

use App\Models\TravelRequest;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Unit tests for TravelRequest model business logic
 */
class TravelRequestModelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2024, 1, 1, 0, 0, 0));
    }

    public function test_travel_request_creation_with_required_fields()
    {
        $user = User::factory()->create();
        $traveler = User::factory()->create();

        $travelRequest = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $traveler->id,
            'requester_name' => $user->name,
            'traveler_name' => $traveler->name,
            'destination' => 'Nova York',
            'departure_date' => '2024-12-01',
            'return_date' => '2024-12-05',
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->assertInstanceOf(TravelRequest::class, $travelRequest);
        $this->assertEquals($user->id, $travelRequest->user_id);
        $this->assertEquals($traveler->id, $travelRequest->traveler_id);
        $this->assertEquals('Nova York', $travelRequest->destination);
        $this->assertEquals(TravelRequest::STATUS_REQUESTED, $travelRequest->status);
        $this->assertNotNull($travelRequest->request_number);
    }

    public function test_travel_request_generates_unique_request_number()
    {
        $user = User::factory()->create();

        $request1 = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Paris',
            'departure_date' => '2024-12-01',
            'return_date' => '2024-12-05',
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $request2 = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'London',
            'departure_date' => '2024-12-10',
            'return_date' => '2024-12-15',
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->assertNotEquals($request1->request_number, $request2->request_number);
        $this->assertStringStartsWith('TR-' . Carbon::getTestNow()->copy()->year, $request1->request_number);
        $this->assertStringStartsWith('TR-' . Carbon::getTestNow()->copy()->year, $request2->request_number);
    }

    public function test_travel_request_calculates_duration_correctly()
    {
        $user = User::factory()->create();

        $travelRequest = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Tokyo',
            'departure_date' => '2024-12-01',
            'return_date' => '2024-12-05',
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->assertEquals(4, $travelRequest->duration);
    }

    public function test_travel_request_formats_destination_properly()
    {
        $user = User::factory()->create();

        $travelRequest = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'nova york',
            'departure_date' => '2024-12-01',
            'return_date' => '2024-12-05',
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->assertEquals('Nova York', $travelRequest->destination);
    }

    public function test_travel_request_status_checks()
    {
        $user = User::factory()->create();

        $travelRequest = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Berlin',
            'departure_date' => '2024-12-01',
            'return_date' => '2024-12-05',
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->assertTrue($travelRequest->isPending);
        $this->assertFalse($travelRequest->isApproved);
        $this->assertFalse($travelRequest->isCancelled);

        $travelRequest->update(['status' => TravelRequest::STATUS_APPROVED]);
        $this->assertFalse($travelRequest->isPending);
        $this->assertTrue($travelRequest->isApproved);
        $this->assertFalse($travelRequest->isCancelled);

        $travelRequest->update(['status' => TravelRequest::STATUS_CANCELLED]);
        $this->assertFalse($travelRequest->isPending);
        $this->assertFalse($travelRequest->isApproved);
        $this->assertTrue($travelRequest->isCancelled);
    }

    public function test_cancellation_rules_for_requested_status()
    {
        $user = User::factory()->create();

        $travelRequest = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Madrid',
            'departure_date' => Carbon::getTestNow()->copy()->addDay()->toDateString(),
            'return_date' => Carbon::getTestNow()->copy()->addDays(3)->toDateString(),
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->assertTrue($travelRequest->canBeCancelled());
    }

    public function test_cancellation_rules_for_approved_status_more_than_7_days()
    {
        $user = User::factory()->create();

        $travelRequest = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Amsterdam',
            'departure_date' => Carbon::getTestNow()->copy()->addDays(10)->toDateString(),
            'return_date' => Carbon::getTestNow()->copy()->addDays(13)->toDateString(),
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        $this->assertTrue($travelRequest->canBeCancelled());
        $this->assertEquals('FREE', $travelRequest->getCancellationCategory());
    }

    public function test_cancellation_rules_for_approved_status_2_to_7_days()
    {
        $user = User::factory()->create();

        $travelRequest = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Prague',
            'departure_date' => Carbon::getTestNow()->copy()->addDays(5)->toDateString(),
            'return_date' => Carbon::getTestNow()->copy()->addDays(8)->toDateString(),
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        $this->assertTrue($travelRequest->canBeCancelled());
        $this->assertEquals('FLEXIBLE', $travelRequest->getCancellationCategory());
    }

    public function test_cancellation_rules_for_approved_status_less_than_2_days()
    {
        $user = User::factory()->create();

        $travelRequest = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Vienna',
            'departure_date' => Carbon::getTestNow()->copy()->addDay()->toDateString(),
            'return_date' => Carbon::getTestNow()->copy()->addDays(3)->toDateString(),
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        $this->assertFalse($travelRequest->canBeCancelled());
        $this->assertEquals('RESTRICTED', $travelRequest->getCancellationCategory());
    }

    public function test_cancellation_rules_for_cancelled_status()
    {
        $user = User::factory()->create();

        $travelRequest = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Barcelona',
            'departure_date' => Carbon::getTestNow()->copy()->addDays(10)->toDateString(),
            'return_date' => Carbon::getTestNow()->copy()->addDays(13)->toDateString(),
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);

        $this->assertFalse($travelRequest->canBeCancelled());
    }

    public function test_can_be_approved_only_when_requested()
    {
        $user = User::factory()->create();

        $travelRequest = TravelRequest::create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'requester_name' => $user->name,
            'traveler_name' => $user->name,
            'destination' => 'Lisbon',
            'departure_date' => Carbon::getTestNow()->copy()->addDays(10)->toDateString(),
            'return_date' => Carbon::getTestNow()->copy()->addDays(13)->toDateString(),
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $this->assertTrue($travelRequest->canBeApproved());

        $travelRequest->update(['status' => TravelRequest::STATUS_APPROVED]);
        $this->assertFalse($travelRequest->canBeApproved());

        $travelRequest->update(['status' => TravelRequest::STATUS_CANCELLED]);
        $this->assertFalse($travelRequest->canBeApproved());
    }

    public function test_travel_request_relationships()
    {
        $requester = User::factory()->create(['name' => 'John Requester']);
        $traveler = User::factory()->create(['name' => 'Jane Traveler']);
        $approver = User::factory()->create(['name' => 'Bob Approver', 'role' => User::ROLE_APPROVER]);

        $travelRequest = TravelRequest::create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
            'requester_name' => $requester->name,
            'traveler_name' => $traveler->name,
            'destination' => 'Rome',
            'departure_date' => Carbon::getTestNow()->copy()->addDays(10)->toDateString(),
            'return_date' => Carbon::getTestNow()->copy()->addDays(13)->toDateString(),
            'status' => TravelRequest::STATUS_APPROVED,
            'approved_by' => $approver->id,
        ]);

        $this->assertEquals($requester->id, $travelRequest->user->id);
        $this->assertEquals($traveler->id, $travelRequest->traveler->id);
        $this->assertEquals($approver->id, $travelRequest->approver->id);
    }

    public function test_scopes_work_correctly()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $request1 = TravelRequest::factory()->create([
            'user_id' => $user1->id,
            'traveler_id' => $user1->id,
            'status' => TravelRequest::STATUS_REQUESTED,
            'destination' => 'Tokyo',
        ]);

        $request2 = TravelRequest::factory()->create([
            'user_id' => $user2->id,
            'traveler_id' => $user2->id,
            'status' => TravelRequest::STATUS_APPROVED,
            'destination' => 'Paris',
        ]);

        $request3 = TravelRequest::factory()->create([
            'user_id' => $user1->id,
            'traveler_id' => $user2->id,
            'status' => TravelRequest::STATUS_CANCELLED,
            'destination' => 'London',
        ]);

        $request4 = TravelRequest::factory()->create([
            'user_id' => $user2->id,
            'traveler_id' => $user1->id,
            'status' => TravelRequest::STATUS_REQUESTED,
            'destination' => 'Berlin',
        ]);

        // Test status scopes
        $this->assertEquals(2, TravelRequest::pending()->count());
        $this->assertEquals(1, TravelRequest::approved()->count());
        $this->assertEquals(1, TravelRequest::cancelled()->count());

        // Test destination scope
        $this->assertEquals(1, TravelRequest::byDestination('Tokyo')->count());
        $this->assertEquals(1, TravelRequest::byDestination('Paris')->count());

        // Test user scope
        $this->assertEquals(2, TravelRequest::forUser($user1->id)->count());
        $this->assertEquals(2, TravelRequest::forUser($user2->id)->count());

        // Test traveler scope
        $this->assertEquals(2, TravelRequest::forTraveler($user1->id)->count());
        $this->assertEquals(2, TravelRequest::forTraveler($user2->id)->count());

        // Test user or traveler scope
        $this->assertEquals(3, TravelRequest::forUserOrTraveler($user1->id)->count());
        $this->assertEquals(3, TravelRequest::forUserOrTraveler($user2->id)->count());
    }
}