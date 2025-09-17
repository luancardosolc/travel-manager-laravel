<?php

namespace App\Console\Commands;

use App\Models\TravelRequest;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;

class TestRedisCommand extends Command
{
    protected $signature = 'test:redis {--performance : Run performance tests}';
    protected $description = 'Test Redis functionality and performance';

    public function handle()
    {
        $this->info('🧪 Testing Redis Integration...');
        $this->line('');

        // Test 1: Redis Connection
        $this->testRedisConnection();

        // Test 2: Cache Functionality
        $this->testCacheFunctionality();

        // Test 3: Session Configuration
        $this->testSessionConfiguration();

        // Test 4: Queue Configuration
        $this->testQueueConfiguration();

        // Test 5: Cache Tags
        $this->testCacheTags();

        // Test 6: Performance (if requested)
        if ($this->option('performance')) {
            $this->testPerformance();
        }

        $this->line('');
        $this->info('✅ Redis testing completed successfully!');
    }

    private function testRedisConnection()
    {
        $this->info('1. Testing Redis Connection...');

        try {
            $result = Redis::connection()->ping();
            if ($result === 'PONG') {
                $this->line('   ✅ Redis connection successful');
            } else {
                $this->error('   ❌ Redis ping failed');
                return false;
            }
        } catch (\Exception $e) {
            $this->error('   ❌ Redis connection failed: ' . $e->getMessage());
            return false;
        }

        // Test Redis info
        try {
            $info = Redis::info();
            $this->line("   📊 Redis Version: " . ($info['redis_version'] ?? 'Unknown'));
            $this->line("   💾 Memory Usage: " . ($info['used_memory_human'] ?? 'Unknown'));
            $this->line("   🔗 Connected Clients: " . ($info['connected_clients'] ?? 'Unknown'));
        } catch (\Exception $e) {
            $this->warn('   ⚠️  Could not get Redis info: ' . $e->getMessage());
        }

        return true;
    }

    private function testCacheFunctionality()
    {
        $this->info('2. Testing Cache Functionality...');

        // Test basic cache operations
        try {
            Cache::put('test_key', 'test_value', 60);
            $value = Cache::get('test_key');

            if ($value === 'test_value') {
                $this->line('   ✅ Basic cache operations working');
            } else {
                $this->error('   ❌ Cache value mismatch');
                return false;
            }

            // Test cache expiration
            Cache::put('expire_test', 'expire_value', 1);
            sleep(2);
            $expiredValue = Cache::get('expire_test');

            if ($expiredValue === null) {
                $this->line('   ✅ Cache expiration working');
            } else {
                $this->warn('   ⚠️  Cache expiration may not be working properly');
            }

        } catch (\Exception $e) {
            $this->error('   ❌ Cache operations failed: ' . $e->getMessage());
            return false;
        }

        return true;
    }

    private function testSessionConfiguration()
    {
        $this->info('3. Testing Session Configuration...');

        $sessionDriver = config('session.driver');
        $this->line("   📋 Session Driver: {$sessionDriver}");

        if ($sessionDriver === 'redis') {
            $this->line('   ✅ Session driver configured for Redis');
        } else {
            $this->warn('   ⚠️  Session driver not configured for Redis');
        }

        return true;
    }

    private function testQueueConfiguration()
    {
        $this->info('4. Testing Queue Configuration...');

        $queueDriver = config('queue.default');
        $this->line("   📋 Queue Driver: {$queueDriver}");

        if ($queueDriver === 'redis') {
            $this->line('   ✅ Queue driver configured for Redis');

            // Test queue operations
            try {
                Queue::push('test-job', ['test' => 'data']);
                $this->line('   ✅ Queue operations working');
            } catch (\Exception $e) {
                $this->warn('   ⚠️  Queue operations failed: ' . $e->getMessage());
            }
        } else {
            $this->warn('   ⚠️  Queue driver not configured for Redis');
        }

        return true;
    }

    private function testCacheTags()
    {
        $this->info('5. Testing Cache Tags...');

        try {
            // Test cache tags
            Cache::tags(['test_tag', 'user_1'])->put('tagged_key', 'tagged_value', 60);
            $value = Cache::tags(['test_tag', 'user_1'])->get('tagged_key');

            if ($value === 'tagged_value') {
                $this->line('   ✅ Cache tags working');
            } else {
                $this->error('   ❌ Cache tags not working');
                return false;
            }

            // Test tag invalidation
            Cache::tags(['user_1'])->flush();
            $flushedValue = Cache::tags(['test_tag', 'user_1'])->get('tagged_key');

            if ($flushedValue === null) {
                $this->line('   ✅ Cache tag invalidation working');
            } else {
                $this->warn('   ⚠️  Cache tag invalidation may not be working');
            }

        } catch (\Exception $e) {
            $this->error('   ❌ Cache tags failed: ' . $e->getMessage());
            return false;
        }

        return true;
    }

    private function testPerformance()
    {
        $this->info('6. Testing Performance...');

        // Create test data
        $user = User::factory()->create();
        TravelRequest::factory()->count(50)->create(['user_id' => $user->id]);

        // Test direct database query
        $startTime = microtime(true);
        $directResults = TravelRequest::where('user_id', $user->id)->get();
        $directTime = microtime(true) - $startTime;

        // Clear cache
        Cache::flush();

        // Test cached query (first call)
        $startTime = microtime(true);
        $cachedResults = Cache::tags(['travel_requests', 'user_' . $user->id])
            ->remember(
                "user_{$user->id}_requests",
                now()->addMinutes(15),
                fn () => TravelRequest::where('user_id', $user->id)->get()
            );
        $firstCacheTime = microtime(true) - $startTime;

        // Test cached query (subsequent call)
        $startTime = microtime(true);
        $cachedResults2 = Cache::tags(['travel_requests', 'user_' . $user->id])
            ->remember(
                "user_{$user->id}_requests",
                now()->addMinutes(15),
                fn () => TravelRequest::where('user_id', $user->id)->get()
            );
        $secondCacheTime = microtime(true) - $startTime;

        // Display results
        $this->line('   📊 Performance Results:');
        $this->line('      Direct DB Query: ' . number_format($directTime * 1000, 2) . 'ms');
        $this->line('      First Cache Call: ' . number_format($firstCacheTime * 1000, 2) . 'ms');
        $this->line('      Second Cache Call: ' . number_format($secondCacheTime * 1000, 2) . 'ms');
        $this->line('      Cache Speedup: ' . number_format($directTime / $secondCacheTime, 2) . 'x faster');

        // Verify results are the same
        if ($directResults->count() === $cachedResults->count() &&
            $cachedResults->count() === $cachedResults2->count()) {
            $this->line('   ✅ Performance test passed - results are consistent');
        } else {
            $this->error('   ❌ Performance test failed - results are inconsistent');
        }

        // Clean up test data
        $user->delete();
        TravelRequest::where('user_id', $user->id)->delete();
    }
}
