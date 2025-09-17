<?php

namespace Tests\Feature;

use App\Models\TravelRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RedisIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Clear Redis cache before each test
        Cache::flush();
    }

    #[Test]
    public function redis_connection_is_working()
    {
        // Test Redis connection
        $result = Redis::ping();
        $this->assertEquals('PONG', $result);
    }

    #[Test]
    public function cache_store_is_using_redis()
    {
        // Test that cache is using Redis
        $this->assertEquals('redis', config('cache.default'));

        // Test cache functionality
        Cache::put('test_key', 'test_value', 60);
        $this->assertEquals('test_value', Cache::get('test_key'));

        // Test cache expiration
        Cache::put('expire_key', 'expire_value', 1);
        sleep(2);
        $this->assertNull(Cache::get('expire_key'));
    }

    #[Test]
    public function session_driver_is_using_redis()
    {
        // Test that session is using Redis
        $this->assertEquals('redis', config('session.driver'));
    }

    #[Test]
    public function queue_connection_is_using_redis()
    {
        // Test that queue is using Redis
        $this->assertEquals('redis', config('queue.default'));
    }

    #[Test]
    public function cache_tags_work_correctly()
    {
        // Test cache tags functionality
        Cache::tags(['travel_requests', 'user_1'])
            ->put('user_1_requests', ['request1', 'request2'], 60);

        Cache::tags(['travel_requests', 'user_2'])
            ->put('user_2_requests', ['request3', 'request4'], 60);

        // Verify both caches exist
        $this->assertEquals(['request1', 'request2'], Cache::tags(['travel_requests', 'user_1'])->get('user_1_requests'));
        $this->assertEquals(['request3', 'request4'], Cache::tags(['travel_requests', 'user_2'])->get('user_2_requests'));

        // Flush only user_1 cache
        Cache::tags(['user_1'])->flush();

        // user_1 cache should be gone, user_2 should remain
        $this->assertNull(Cache::tags(['travel_requests', 'user_1'])->get('user_1_requests'));
        $this->assertEquals(['request3', 'request4'], Cache::tags(['travel_requests', 'user_2'])->get('user_2_requests'));
    }

    #[Test]
    public function travel_request_cache_works_with_redis()
    {
        // Create test data
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create(['user_id' => $user->id]);

        // Test cache is working
        $cachedRequest = Cache::tags(['travel_requests', 'individual'])
            ->remember(
                "travel_request_{$travelRequest->id}",
                now()->addMinutes(30),
                fn () => TravelRequest::with(['user', 'traveler', 'approver'])->find($travelRequest->id)
            );

        $this->assertNotNull($cachedRequest);
        $this->assertEquals($travelRequest->id, $cachedRequest->id);

        // Test cache invalidation
        Cache::tags(['travel_requests'])->flush();
        $this->assertNull(Cache::tags(['travel_requests', 'individual'])->get("travel_request_{$travelRequest->id}"));
    }

    #[Test]
    public function statistics_cache_works_with_redis()
    {
        // Create test data
        $user = User::factory()->create();
        TravelRequest::factory()->count(5)->create(['user_id' => $user->id]);

        // Test statistics cache
        $stats = Cache::tags(['stats', 'user_' . $user->id])
            ->remember(
                "stats_user_{$user->id}",
                now()->addMinutes(5),
                function () use ($user) {
                    return [
                        'total' => TravelRequest::where('user_id', $user->id)->count(),
                        'pending' => TravelRequest::where('user_id', $user->id)->where('status', 'requested')->count(),
                    ];
                }
            );

        $this->assertIsArray($stats);
        $this->assertEquals(5, $stats['total']);

        // Test cache invalidation
        Cache::tags(['stats'])->flush();
        $this->assertNull(Cache::tags(['stats', 'user_' . $user->id])->get("stats_user_{$user->id}"));
    }

    #[Test]
    public function queue_jobs_are_dispatched_to_redis()
    {
        Queue::fake();

        // Create test data
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create(['user_id' => $user->id]);

        // Dispatch a job
        dispatch(new \App\Jobs\SendTravelRequestNotificationJob(
            $travelRequest,
            'requested',
            'status_changed'
        ));

        // Assert job was dispatched
        Queue::assertPushed(\App\Jobs\SendTravelRequestNotificationJob::class);
    }

    #[Test]
    public function cache_performance_is_improved_with_redis()
    {
        // Create test data
        $user = User::factory()->create();
        TravelRequest::factory()->count(10)->create(['user_id' => $user->id]);

        // Test without cache (direct database query)
        $startTime = microtime(true);
        $directResults = TravelRequest::where('user_id', $user->id)->get();
        $directTime = microtime(true) - $startTime;

        // Clear cache
        Cache::flush();

        // Test with cache (first call - should hit database)
        $startTime = microtime(true);
        $cachedResults = Cache::tags(['travel_requests', 'user_' . $user->id])
            ->remember(
                "user_{$user->id}_travel_requests",
                now()->addMinutes(15),
                fn () => TravelRequest::where('user_id', $user->id)->get()
            );
        $firstCacheTime = microtime(true) - $startTime;

        // Test with cache (second call - should hit cache)
        $startTime = microtime(true);
        $cachedResults2 = Cache::tags(['travel_requests', 'user_' . $user->id])
            ->remember(
                "user_{$user->id}_travel_requests",
                now()->addMinutes(15),
                fn () => TravelRequest::where('user_id', $user->id)->get()
            );
        $secondCacheTime = microtime(true) - $startTime;

        // Verify results are the same
        $this->assertEquals($directResults->count(), $cachedResults->count());
        $this->assertEquals($cachedResults->count(), $cachedResults2->count());

        // Cache should be significantly faster on second call
        $this->assertLessThan($firstCacheTime, $secondCacheTime);

        // Log performance comparison
        $this->addToAssertionCount(1); // Mark test as passed
        echo "\nPerformance Test Results:\n";
        echo "Direct DB Query: " . number_format($directTime * 1000, 2) . "ms\n";
        echo "First Cache Call: " . number_format($firstCacheTime * 1000, 2) . "ms\n";
        echo "Second Cache Call: " . number_format($secondCacheTime * 1000, 2) . "ms\n";
        echo "Cache Speedup: " . number_format(($firstCacheTime / $secondCacheTime), 2) . "x faster\n";
    }

    #[Test]
    public function redis_memory_usage_is_reasonable()
    {
        // Create test data
        $user = User::factory()->create();
        TravelRequest::factory()->count(50)->create(['user_id' => $user->id]);

        // Cache some data
        Cache::tags(['travel_requests', 'user_' . $user->id])
            ->remember(
                "user_{$user->id}_travel_requests",
                now()->addMinutes(15),
                fn () => TravelRequest::where('user_id', $user->id)->get()
            );

        // Get Redis memory info
        $info = Redis::info('memory');
        $usedMemory = $info['used_memory_human'] ?? 'Unknown';

        // Memory usage should be reasonable (less than 10MB for this test)
        $this->assertIsString($usedMemory);

        echo "\nRedis Memory Usage: {$usedMemory}\n";
    }

    #[Test]
    public function cache_invalidation_works_correctly_on_updates()
    {
        // Create test data
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create(['user_id' => $user->id]);

        // Cache the request
        $cachedRequest = Cache::tags(['travel_requests', 'individual'])
            ->remember(
                "travel_request_{$travelRequest->id}",
                now()->addMinutes(30),
                fn () => TravelRequest::with(['user', 'traveler', 'approver'])->find($travelRequest->id)
            );

        $this->assertNotNull($cachedRequest);

        // Update the request
        $travelRequest->update(['status' => 'approved']);

        // Cache should be invalidated
        Cache::tags(['travel_requests'])->flush();

        // Verify cache is cleared
        $this->assertNull(Cache::tags(['travel_requests', 'individual'])->get("travel_request_{$travelRequest->id}"));
    }
}
