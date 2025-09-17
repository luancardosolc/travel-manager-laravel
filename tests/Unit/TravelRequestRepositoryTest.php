<?php

namespace Tests\Unit;

use App\Models\TravelRequest;
use App\Models\User;
use App\Repositories\TravelRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TravelRequestRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private TravelRequestRepository $repository;
    private User $user1;
    private User $user2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new TravelRequestRepository(new TravelRequest());

        // Create test users
        $this->user1 = User::factory()->create(['name' => 'João Silva']);
        $this->user2 = User::factory()->create(['name' => 'Maria Santos']);
    }

    #[Test]
    public function it_can_filter_by_status()
    {
        // Create test data
        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'status' => TravelRequest::STATUS_REQUESTED
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'status' => TravelRequest::STATUS_APPROVED
        ]);

        // Test filtering by requested status
        $result = $this->repository->getPaginated(['status' => TravelRequest::STATUS_REQUESTED]);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(1, $result->total());
        $this->assertEquals(TravelRequest::STATUS_REQUESTED, $result->first()->status);
    }

    #[Test]
    public function it_can_filter_by_destination()
    {
        // Create test data
        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'destination' => 'Nova York'
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'destination' => 'Londres'
        ]);

        // Test filtering by destination (partial match)
        $result = $this->repository->getPaginated(['destination' => 'Nova']);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Nova York', $result->first()->destination);
    }

    #[Test]
    public function it_can_filter_by_departure_date_range()
    {
        // Create test data
        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'departure_date' => '2024-02-15',
            'return_date' => '2024-02-20'
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'departure_date' => '2024-03-15',
            'return_date' => '2024-03-20'
        ]);

        // Test filtering by departure date range
        $result = $this->repository->getPaginated([
            'departure_date_from' => '2024-02-01',
            'departure_date_to' => '2024-02-28'
        ]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('2024-02-15', $result->first()->departure_date->format('Y-m-d'));
    }

    #[Test]
    public function it_can_filter_by_return_date_range()
    {
        // Create test data
        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'departure_date' => '2024-02-15',
            'return_date' => '2024-02-20'
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'departure_date' => '2024-03-15',
            'return_date' => '2024-03-20'
        ]);

        // Test filtering by return date range
        $result = $this->repository->getPaginated([
            'return_date_from' => '2024-02-01',
            'return_date_to' => '2024-02-28'
        ]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('2024-02-20', $result->first()->return_date->format('Y-m-d'));
    }

    #[Test]
    public function it_can_filter_by_created_date_range()
    {
        // Create test data with specific created_at dates
        $travelRequest1 = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'destination' => 'Paris'
        ]);

        $travelRequest1->created_at = '2024-01-15 10:00:00';
        $travelRequest1->save();

        $travelRequest2 = TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'destination' => 'Tokyo'
        ]);

        $travelRequest2->created_at = '2024-02-15 10:00:00';
        $travelRequest2->save();

        // Test filtering by created date range
        $result = $this->repository->getPaginated([
            'created_date_from' => '2024-01-01',
            'created_date_to' => '2024-01-31'
        ]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Paris', $result->first()->destination);
    }

    #[Test]
    public function it_can_filter_by_user_id()
    {
        // Create test data
        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'destination' => 'Paris'
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user2->id,
            'destination' => 'Tokyo'
        ]);

        // Test filtering by user_id
        $result = $this->repository->getPaginated(['user_id' => $this->user1->id]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($this->user1->id, $result->first()->user_id);
    }

    #[Test]
    public function it_can_combine_multiple_filters()
    {
        // Create test data
        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'destination' => 'Nova York',
            'status' => TravelRequest::STATUS_APPROVED,
            'departure_date' => '2024-02-15',
            'return_date' => '2024-02-20'
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'destination' => 'Nova York',
            'status' => TravelRequest::STATUS_REQUESTED,
            'departure_date' => '2024-02-15',
            'return_date' => '2024-02-20'
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user2->id,
            'destination' => 'Londres',
            'status' => TravelRequest::STATUS_APPROVED,
            'departure_date' => '2024-02-15',
            'return_date' => '2024-02-20'
        ]);

        // Test combining multiple filters
        $result = $this->repository->getPaginated([
            'destination' => 'Nova',
            'status' => TravelRequest::STATUS_APPROVED,
            'user_id' => $this->user1->id
        ]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Nova York', $result->first()->destination);
        $this->assertEquals(TravelRequest::STATUS_APPROVED, $result->first()->status);
        $this->assertEquals($this->user1->id, $result->first()->user_id);
    }

    #[Test]
    public function it_ignores_empty_filter_values()
    {
        // Create test data
        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'destination' => 'Paris'
        ]);

        // Test with empty filter values
        $result = $this->repository->getPaginated([
            'status' => '',
            'destination' => null,
            'user_id' => 0
        ]);

        // Should return all records since empty values are ignored
        $this->assertEquals(1, $result->total());
    }

    #[Test]
    public function it_can_filter_user_requests_with_filters()
    {
        // Create test data
        TravelRequest::factory()->create([
            'user_id' => $this->user1->id,
            'traveler_id' => $this->user1->id,
            'destination' => 'Paris',
            'status' => TravelRequest::STATUS_APPROVED
        ]);

        TravelRequest::factory()->create([
            'user_id' => $this->user2->id,
            'traveler_id' => $this->user2->id,
            'destination' => 'Tokyo',
            'status' => TravelRequest::STATUS_APPROVED
        ]);

        // Test filtering user requests
        $result = $this->repository->getUserRequestsWithFilters($this->user1->id, [
            'status' => TravelRequest::STATUS_APPROVED
        ]);

        $this->assertEquals(1, $result->total());
        $this->assertEquals('Paris', $result->first()->destination);
    }

    #[Test]
    public function it_includes_user_requests_where_user_is_traveler()
    {
        // Create test data where user1 is the traveler but not the requester
        TravelRequest::factory()->create([
            'user_id' => $this->user2->id, // user2 is the requester
            'traveler_id' => $this->user1->id, // user1 is the traveler
            'destination' => 'Paris'
        ]);

        // Test that user1 can see requests where they are the traveler
        $result = $this->repository->getUserRequestsWithFilters($this->user1->id, []);

        $this->assertEquals(1, $result->total());
        $this->assertEquals($this->user1->id, $result->first()->traveler_id);
    }

    #[Test]
    public function it_respects_per_page_parameter()
    {
        // Create multiple test records
        TravelRequest::factory()->count(5)->create([
            'user_id' => $this->user1->id
        ]);

        // Test with custom per_page
        $result = $this->repository->getPaginated([], 3);

        $this->assertEquals(3, $result->perPage());
        $this->assertEquals(5, $result->total());
        $this->assertEquals(2, $result->lastPage());
    }
}
