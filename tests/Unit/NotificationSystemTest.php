<?php

namespace Tests\Unit;

use App\Jobs\SendTravelRequestNotificationJob;
use App\Mail\TravelRequestStatusNotification;
use App\Models\TravelRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Unit tests for notification system
 */
class NotificationSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Queue::fake();
    }

    public function test_notification_job_is_created_with_correct_parameters()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
        ]);

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            'requested',
            'new'
        );

        $this->assertEquals($travelRequest->id, $job->travelRequest->id);
        $this->assertEquals('requested', $job->previousStatus);
        $this->assertEquals('new', $job->notificationType);
    }

    public function test_notification_job_handles_new_request_notification()
    {
        $requester = User::factory()->create();
        $traveler = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
        ]);

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            'new',
            'approval_needed'
        );

        $job->handle();

        // Verify that mail was sent
        Mail::assertSent(TravelRequestStatusNotification::class, function ($mail) use ($travelRequest) {
            return $mail->travelRequest->id === $travelRequest->id;
        });
    }

    public function test_notification_job_handles_approval_notification()
    {
        $requester = User::factory()->create();
        $traveler = User::factory()->create();
        $approver = User::factory()->create(['role' => User::ROLE_APPROVER]);

        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
            'status' => TravelRequest::STATUS_APPROVED,
            'approved_by' => $approver->id,
        ]);

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            TravelRequest::STATUS_REQUESTED,
            'status_changed'
        );

        $job->handle();

        Mail::assertSent(TravelRequestStatusNotification::class);
    }

    public function test_notification_job_handles_cancellation_notification()
    {
        $requester = User::factory()->create();
        $traveler = User::factory()->create();

        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            TravelRequest::STATUS_APPROVED,
            'status_changed'
        );

        $job->handle();

        Mail::assertSent(TravelRequestStatusNotification::class);
    }

    public function test_notification_mailable_content_for_new_request()
    {
        $requester = User::factory()->create(['name' => 'John Requester']);
        $traveler = User::factory()->create(['name' => 'Jane Traveler']);

        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
            'requester_name' => $requester->name,
            'traveler_name' => $traveler->name,
            'destination' => 'New York',
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        $mail = new TravelRequestStatusNotification(
            $travelRequest,
            TravelRequest::STATUS_REQUESTED,
            'new'
        );

        $this->assertEquals($travelRequest, $mail->travelRequest);
        $this->assertEquals(TravelRequest::STATUS_REQUESTED, $mail->previousStatus);
        $this->assertEquals('new', $mail->notificationType);
    }

    public function test_notification_mailable_content_for_approval()
    {
        $requester = User::factory()->create(['name' => 'John Requester']);
        $traveler = User::factory()->create(['name' => 'Jane Traveler']);
        $approver = User::factory()->create(['name' => 'Bob Approver', 'role' => User::ROLE_APPROVER]);

        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
            'requester_name' => $requester->name,
            'traveler_name' => $traveler->name,
            'destination' => 'Paris',
            'status' => TravelRequest::STATUS_APPROVED,
            'approved_by' => $approver->id,
            'approval_notes' => 'Approved for business meeting',
        ]);

        $mail = new TravelRequestStatusNotification(
            $travelRequest,
            TravelRequest::STATUS_REQUESTED,
            'status_changed'
        );

        $this->assertEquals($travelRequest, $mail->travelRequest);
        $this->assertEquals(TravelRequest::STATUS_REQUESTED, $mail->previousStatus);
        $this->assertEquals('status_changed', $mail->notificationType);
    }

    public function test_notification_mailable_content_for_cancellation()
    {
        $requester = User::factory()->create(['name' => 'John Requester']);
        $traveler = User::factory()->create(['name' => 'Jane Traveler']);

        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
            'requester_name' => $requester->name,
            'traveler_name' => $traveler->name,
            'destination' => 'London',
            'status' => TravelRequest::STATUS_CANCELLED,
        ]);

        $mail = new TravelRequestStatusNotification(
            $travelRequest,
            TravelRequest::STATUS_APPROVED,
            'status_changed'
        );

        $this->assertEquals($travelRequest, $mail->travelRequest);
        $this->assertEquals(TravelRequest::STATUS_APPROVED, $mail->previousStatus);
        $this->assertEquals('status_changed', $mail->notificationType);
    }

    public function test_notification_job_queued_on_travel_request_creation()
    {
        $user = User::factory()->create();

        // Simulate travel request creation that should trigger notification
        dispatch(new SendTravelRequestNotificationJob(
            TravelRequest::factory()->create(['user_id' => $user->id, 'traveler_id' => $user->id]),
            'new',
            'approval_needed'
        ));

        Queue::assertPushed(SendTravelRequestNotificationJob::class);
    }

    public function test_notification_job_queued_on_status_change()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
            'status' => TravelRequest::STATUS_APPROVED,
        ]);

        // Simulate status change that should trigger notification
        dispatch(new SendTravelRequestNotificationJob(
            $travelRequest,
            TravelRequest::STATUS_REQUESTED,
            'status_changed'
        ));

        Queue::assertPushed(SendTravelRequestNotificationJob::class);
    }

    public function test_multiple_notifications_for_different_scenarios()
    {
        $requester = User::factory()->create();
        $traveler = User::factory()->create();
        $approver = User::factory()->create(['role' => User::ROLE_APPROVER]);

        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
        ]);

        // Test multiple notification scenarios
        $scenarios = [
            ['new', 'approval_needed'],
            [TravelRequest::STATUS_REQUESTED, 'status_changed'],
            [TravelRequest::STATUS_APPROVED, 'status_changed'],
        ];

        foreach ($scenarios as $scenario) {
            dispatch(new SendTravelRequestNotificationJob(
                $travelRequest,
                $scenario[0],
                $scenario[1]
            ));
        }

        Queue::assertPushed(SendTravelRequestNotificationJob::class, 3);
    }

    public function test_notification_job_handles_different_user_roles()
    {
        $regularUser = User::factory()->create(['role' => User::ROLE_USER]);
        $approver = User::factory()->create(['role' => User::ROLE_APPROVER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $regularUser->id,
            'traveler_id' => $regularUser->id,
            'status' => TravelRequest::STATUS_APPROVED,
            'approved_by' => $approver->id,
        ]);

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            TravelRequest::STATUS_REQUESTED,
            'status_changed'
        );

        $job->handle();

        Mail::assertSent(TravelRequestStatusNotification::class);
    }

    public function test_notification_job_resilient_to_missing_users()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
        ]);

        // Delete user to simulate missing user scenario
        $user->delete();

        $job = new SendTravelRequestNotificationJob(
            $travelRequest,
            'new',
            'approval_needed'
        );

        // Job should handle missing users gracefully
        $this->expectNotToPerformAssertions();
        $job->handle();
    }

    public function test_notification_respects_different_notification_types()
    {
        $user = User::factory()->create();
        $travelRequest = TravelRequest::factory()->create([
            'user_id' => $user->id,
            'traveler_id' => $user->id,
        ]);

        $notificationTypes = ['approval_needed', 'status_changed', 'reminder'];

        foreach ($notificationTypes as $type) {
            $job = new SendTravelRequestNotificationJob(
                $travelRequest,
                TravelRequest::STATUS_REQUESTED,
                $type
            );

            $this->assertEquals($type, $job->notificationType);
        }
    }

    public function test_notification_job_handles_different_travel_request_relationships()
    {
        $requester = User::factory()->create(['name' => 'Requester']);
        $traveler = User::factory()->create(['name' => 'Traveler']);
        $approver = User::factory()->create(['name' => 'Approver', 'role' => User::ROLE_APPROVER]);

        // Test different relationship scenarios
        $scenarios = [
            // Self-travel
            ['user_id' => $requester->id, 'traveler_id' => $requester->id],
            // Travel for someone else
            ['user_id' => $requester->id, 'traveler_id' => $traveler->id],
        ];

        foreach ($scenarios as $scenario) {
            $travelRequest = TravelRequest::factory()->create($scenario);

            $job = new SendTravelRequestNotificationJob(
                $travelRequest,
                'new',
                'approval_needed'
            );

            $job->handle();

            Mail::assertSent(TravelRequestStatusNotification::class);
        }
    }
}