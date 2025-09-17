<?php

namespace Tests\Unit;

use App\Models\TravelRequest;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Unit tests for TravelRequest filtering functionality
 */
class TravelRequestFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test data
        $this->user1 = User::factory()->create();
        $this->user2 = User::factory()->create();

        // Create travel requests with different attributes for filtering
        $this->requestPending = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user1->id,
            'destination' => 'New York',
            'departure_date' => Carbon::now()->addDays(10),
            'return_date' => Carbon::now()->addDays(13),
            'status' => TravelRequest::STATUS_REQUESTED,
            'created_at' => Carbon::now()->subDays(5),
        ]);

        $this->requestApproved = TravelRequest::factory()->create([
            'user_id' => $this->user2->id,
            'traveler_id' => $this->user2->id,
            'destination' => 'Paris',
            'departure_date' => Carbon::now()->addDays(20),
            'return_date' => Carbon::now()->addDays(25),
            'status' => TravelRequest::STATUS_APPROVED,
            'created_at' => Carbon::now()->subDays(10),
        ]);

        $this->requestCancelled = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user2->id,
            'destination' => 'London',
            'departure_date' => Carbon::now()->addDays(30),
            'return_date' => Carbon::now()->addDays(35),
            'status' => TravelRequest::STATUS_CANCELLED,
            'created_at' => Carbon::now()->subDays(15),
        ]);

        $this->requestOldDeparture = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user1->id,
            'destination' => 'Tokyo',
            'departure_date' => Carbon::now()->addDays(5),
            'return_date' => Carbon::now()->addDays(8),
            'status' => TravelRequest::STATUS_REQUESTED,
            'created_at' => Carbon::now()->subDays(20),
        ]);
    }

    public function test_filter_by_status_requested()
    {
        $requests = TravelRequest::byStatus(TravelRequest::STATUS_REQUESTED)->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
        $this->assertTrue($requests->contains($this->requestOldDeparture));
        $this->assertFalse($requests->contains($this->requestApproved));
        $this->assertFalse($requests->contains($this->requestCancelled));
    }

    public function test_filter_by_status_approved()
    {
        $requests = TravelRequest::byStatus(TravelRequest::STATUS_APPROVED)->get();

        $this->assertEquals(1, $requests->count());
        $this->assertTrue($requests->contains($this->requestApproved));
    }

    public function test_filter_by_status_cancelled()
    {
        $requests = TravelRequest::byStatus(TravelRequest::STATUS_CANCELLED)->get();

        $this->assertEquals(1, $requests->count());
        $this->assertTrue($requests->contains($this->requestCancelled));
    }

    public function test_filter_by_destination_exact_match()
    {
        $requests = TravelRequest::byDestination('New York')->get();

        $this->assertEquals(1, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
    }

    public function test_filter_by_destination_partial_match()
    {
        $requests = TravelRequest::byDestination('York')->get();

        $this->assertEquals(1, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
    }

    public function test_filter_by_destination_case_insensitive()
    {
        $requests = TravelRequest::byDestination('new york')->get();

        $this->assertEquals(1, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
    }

    public function test_filter_by_travel_date_from()
    {
        $fromDate = Carbon::now()->addDays(15)->format('Y-m-d');
        $requests = TravelRequest::travelDateFrom($fromDate)->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestApproved));
        $this->assertTrue($requests->contains($this->requestCancelled));
        $this->assertFalse($requests->contains($this->requestPending));
        $this->assertFalse($requests->contains($this->requestOldDeparture));
    }

    public function test_filter_by_travel_date_to()
    {
        $toDate = Carbon::now()->addDays(15)->format('Y-m-d');
        $requests = TravelRequest::travelDateTo($toDate)->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
        $this->assertTrue($requests->contains($this->requestOldDeparture));
        $this->assertFalse($requests->contains($this->requestApproved));
        $this->assertFalse($requests->contains($this->requestCancelled));
    }

    public function test_filter_by_created_date_from()
    {
        $fromDate = Carbon::now()->subDays(12)->format('Y-m-d');
        $requests = TravelRequest::createdDateFrom($fromDate)->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
        $this->assertTrue($requests->contains($this->requestApproved));
        $this->assertFalse($requests->contains($this->requestCancelled));
        $this->assertFalse($requests->contains($this->requestOldDeparture));
    }

    public function test_filter_by_created_date_to()
    {
        $toDate = Carbon::now()->subDays(12)->format('Y-m-d');
        $requests = TravelRequest::createdDateTo($toDate)->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestCancelled));
        $this->assertTrue($requests->contains($this->requestOldDeparture));
        $this->assertFalse($requests->contains($this->requestPending));
        $this->assertFalse($requests->contains($this->requestApproved));
    }

    public function test_filter_by_user_id()
    {
        $requests = TravelRequest::forUser($this->user1->id)->get();

        $this->assertEquals(3, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
        $this->assertTrue($requests->contains($this->requestCancelled));
        $this->assertTrue($requests->contains($this->requestOldDeparture));
        $this->assertFalse($requests->contains($this->requestApproved));
    }

    public function test_filter_by_traveler_id()
    {
        $requests = TravelRequest::forTraveler($this->user2->id)->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestApproved));
        $this->assertTrue($requests->contains($this->requestCancelled));
        $this->assertFalse($requests->contains($this->requestPending));
        $this->assertFalse($requests->contains($this->requestOldDeparture));
    }

    public function test_filter_for_user_or_traveler()
    {
        $requests = TravelRequest::forUserOrTraveler($this->user1->id)->get();

        $this->assertEquals(3, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
        $this->assertTrue($requests->contains($this->requestCancelled));
        $this->assertTrue($requests->contains($this->requestOldDeparture));
        $this->assertFalse($requests->contains($this->requestApproved));

        $requests2 = TravelRequest::forUserOrTraveler($this->user2->id)->get();

        $this->assertEquals(2, $requests2->count());
        $this->assertTrue($requests2->contains($this->requestApproved));
        $this->assertTrue($requests2->contains($this->requestCancelled));
    }

    public function test_filter_by_pending_scope()
    {
        $requests = TravelRequest::pending()->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
        $this->assertTrue($requests->contains($this->requestOldDeparture));
    }

    public function test_filter_by_approved_scope()
    {
        $requests = TravelRequest::approved()->get();

        $this->assertEquals(1, $requests->count());
        $this->assertTrue($requests->contains($this->requestApproved));
    }

    public function test_filter_by_cancelled_scope()
    {
        $requests = TravelRequest::cancelled()->get();

        $this->assertEquals(1, $requests->count());
        $this->assertTrue($requests->contains($this->requestCancelled));
    }

    public function test_combine_multiple_filters()
    {
        // Filter by status and user
        $requests = TravelRequest::byStatus(TravelRequest::STATUS_REQUESTED)
            ->forUser($this->user1->id)
            ->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
        $this->assertTrue($requests->contains($this->requestOldDeparture));

        // Filter by destination and status
        $requests2 = TravelRequest::byDestination('Paris')
            ->byStatus(TravelRequest::STATUS_APPROVED)
            ->get();

        $this->assertEquals(1, $requests2->count());
        $this->assertTrue($requests2->contains($this->requestApproved));

        // Filter by date range
        $fromDate = Carbon::now()->addDays(8)->format('Y-m-d');
        $toDate = Carbon::now()->addDays(25)->format('Y-m-d');
        $requests3 = TravelRequest::travelDateFrom($fromDate)
            ->travelDateTo($toDate)
            ->get();

        $this->assertEquals(2, $requests3->count());
        $this->assertTrue($requests3->contains($this->requestPending));
        $this->assertTrue($requests3->contains($this->requestApproved));
    }

    public function test_filter_with_no_results()
    {
        $requests = TravelRequest::byDestination('NonExistentCity')->get();
        $this->assertEquals(0, $requests->count());

        $requests2 = TravelRequest::forUser(999)->get();
        $this->assertEquals(0, $requests2->count());

        $futureDate = Carbon::now()->addDays(100)->format('Y-m-d');
        $requests3 = TravelRequest::travelDateFrom($futureDate)->get();
        $this->assertEquals(0, $requests3->count());
    }

    public function test_filter_by_travel_date_range()
    {
        // Test filtering by departure and return date ranges
        $departureFrom = Carbon::now()->addDays(8)->format('Y-m-d');
        $departureTo = Carbon::now()->addDays(22)->format('Y-m-d');

        $requests = TravelRequest::where('departure_date', '>=', $departureFrom)
            ->where('departure_date', '<=', $departureTo)
            ->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
        $this->assertTrue($requests->contains($this->requestApproved));
    }

    public function test_filter_case_insensitive_destination()
    {
        // Test various case combinations
        $testCases = ['NEW YORK', 'new york', 'New York', 'nEw YoRk'];

        foreach ($testCases as $searchTerm) {
            $requests = TravelRequest::byDestination($searchTerm)->get();
            $this->assertEquals(1, $requests->count(), "Failed for search term: {$searchTerm}");
            $this->assertTrue($requests->contains($this->requestPending));
        }
    }

    public function test_filter_by_created_date_range()
    {
        $createdFrom = Carbon::now()->subDays(18)->format('Y-m-d');
        $createdTo = Carbon::now()->subDays(8)->format('Y-m-d');

        $requests = TravelRequest::createdDateFrom($createdFrom)
            ->createdDateTo($createdTo)
            ->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestApproved));
        $this->assertTrue($requests->contains($this->requestCancelled));
    }

    public function test_complex_filter_combination()
    {
        // Create additional test data
        $additionalRequest = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user1->id,
            'destination' => 'New York Business',
            'departure_date' => Carbon::now()->addDays(12),
            'return_date' => Carbon::now()->addDays(15),
            'status' => TravelRequest::STATUS_REQUESTED,
            'created_at' => Carbon::now()->subDays(3),
        ]);

        // Complex filter: user1's requests, to New York, departing in next 2 weeks, requested status
        $requests = TravelRequest::forUser($this->user1->id)
            ->byDestination('New York')
            ->byStatus(TravelRequest::STATUS_REQUESTED)
            ->travelDateFrom(Carbon::now()->format('Y-m-d'))
            ->where('departure_date', '<=', Carbon::now()->addDays(14)->format('Y-m-d'))
            ->get();

        $this->assertEquals(2, $requests->count());
        $this->assertTrue($requests->contains($this->requestPending));
        $this->assertTrue($requests->contains($additionalRequest));
    }
}