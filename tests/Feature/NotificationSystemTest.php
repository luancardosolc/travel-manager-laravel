<?php

namespace Tests\Feature;

use App\Jobs\SendTravelRequestNotificationJob;
use App\Mail\TravelRequestStatusNotification;
use App\Models\TravelRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NotificationSystemTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function notification_job_is_dispatched_when_travel_request_is_created()
    {
        Queue::fake();

        $user = User::factory()->create();
        $this->actingAs($user);

        $travelRequestData = [
            'destination' => 'Nova York',
            'departure_date' => now()->addDays(7)->format('Y-m-d'),
            'return_date' => now()->addDays(10)->format('Y-m-d'),
            'purpose' => 'Reunião de negócios',
        ];

        $response = $this->postJson('/api/v1/travel-requests', $travelRequestData);

        $response->assertStatus(201);
        Queue::assertPushed(SendTravelRequestNotificationJob::class);
    }

    #[Test]
    public function notification_job_is_dispatched_when_travel_request_status_changes()
    {
        Queue::fake();

        $user = User::factory()->create();
        $approver = User::factory()->create(['role' => 'approver']);
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => 'requested'
        ]);

        $this->actingAs($approver);

        $response = $this->patchJson("/api/v1/travel-requests/{$travelRequest->id}/approve", [
            'notes' => 'Aprovado para reunião de negócios'
        ]);

        $response->assertStatus(200);
        Queue::assertPushed(SendTravelRequestNotificationJob::class);
    }

    #[Test]
    public function notification_email_is_sent_correctly()
    {
        Mail::fake();

        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => 'approved'
        ]);

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            'requested',
            'status_changed'
        );

        $job->handle();

        Mail::assertSent(TravelRequestStatusNotification::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }

    #[Test]
    public function notification_job_handles_failures_gracefully()
    {
        Mail::fake();

        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => 'approved'
        ]);

        // Mock Mail to throw exception
        Mail::shouldReceive('to->send')
            ->andThrow(new \Exception('Mail service unavailable'));

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            'requested',
            'status_changed'
        );

        $this->expectException(\Exception::class);
        $job->handle();
    }

    #[Test]
    public function notification_job_retries_on_failure()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'status' => 'approved'
        ]);

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            'requested',
            'status_changed'
        );

        $this->assertEquals(3, $job->tries);
        $this->assertEquals([10, 30, 60], $job->backoff);
    }


    #[Test]
    public function notification_system_works_with_redis_queue()
    {
        // Test that jobs are properly queued in Redis
        $this->assertEquals('redis', config('queue.default'));

        Queue::fake();

        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create(['user_id' => $user->id]);

        dispatch(new SendTravelRequestNotificationJob(
            $travelRequest,
            'requested',
            'status_changed'
        ));

        Queue::assertPushed(SendTravelRequestNotificationJob::class, function ($job) use ($travelRequest) {
            return $job->travelRequest->id === $travelRequest->id;
        });
    }

    #[Test]
    public function notification_recipients_are_correctly_determined()
    {
        $requester = User::factory()->create();
        $traveler = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
        ]);

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            'requested',
            'status_changed'
        );

        // Use reflection to test private method
        $reflection = new \ReflectionClass($job);
        $method = $reflection->getMethod('getRecipients');
        $method->setAccessible(true);

        $recipients = $method->invoke($job);

        $this->assertCount(2, $recipients);
        $recipientIds = collect($recipients)->pluck('id')->toArray();
        $this->assertContains($requester->id, $recipientIds);
        $this->assertContains($traveler->id, $recipientIds);
    }

    #[Test]
    public function approval_notification_includes_approvers()
    {
        $requester = User::factory()->create();
        $approver = User::factory()->create(['role' => 'approver']);
        $admin = User::factory()->create(['role' => 'admin']);

        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
        ]);

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            'requested',
            'approval_needed'
        );

        // Use reflection to test private method
        $reflection = new \ReflectionClass($job);
        $method = $reflection->getMethod('getRecipients');
        $method->setAccessible(true);

        $recipients = $method->invoke($job);

        $this->assertGreaterThanOrEqual(3, count($recipients));
        $recipientIds = collect($recipients)->pluck('id')->toArray();
        $this->assertContains($requester->id, $recipientIds);
        $this->assertContains($approver->id, $recipientIds);
        $this->assertContains($admin->id, $recipientIds);
    }
}
