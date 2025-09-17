<?php

namespace App\Jobs;

use App\Mail\TravelRequestStatusNotification;
use App\Models\TravelRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable as QueueableTrait;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendTravelRequestNotificationJob implements ShouldQueue
{
    use QueueableTrait;

    public $timeout = 60;
    public $tries = 3;
    public $backoff = [10, 30, 60]; // Retry delays in seconds

    /**
     * Create a new job instance.
     */
    public function __construct(
        public TravelRequest $travelRequest,
        public string $previousStatus,
        public string $notificationType = 'status_changed'
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('SendTravelRequestNotificationJob iniciado', [
            'travel_request_id' => $this->travelRequest->id,
            'request_number' => $this->travelRequest->request_number,
            'previous_status' => $this->previousStatus,
            'current_status' => $this->travelRequest->status,
            'notification_type' => $this->notificationType,
            'timestamp' => now()
        ]);

        try {
            // Determine recipients based on notification type
            $recipients = $this->getRecipients();

            foreach ($recipients as $recipient) {
                $this->sendNotification($recipient);
            }

            Log::info('SendTravelRequestNotificationJob executado com sucesso', [
                'travel_request_id' => $this->travelRequest->id,
                'request_number' => $this->travelRequest->request_number,
                'recipients_count' => count($recipients),
                'timestamp' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Erro ao enviar notificação de travel request', [
                'travel_request_id' => $this->travelRequest->id,
                'request_number' => $this->travelRequest->request_number,
                'error' => $e->getMessage(),
                'timestamp' => now()
            ]);

            throw $e;
        }
    }

    /**
     * Get recipients for the notification
     */
    private function getRecipients(): array
    {
        $recipients = [];

        // Always notify the requester
        if ($this->travelRequest->user) {
            $recipients[] = $this->travelRequest->user;
        }

        // Notify the traveler if different from requester
        if ($this->travelRequest->traveler &&
            $this->travelRequest->traveler->id !== $this->travelRequest->user_id) {
            $recipients[] = $this->travelRequest->traveler;
        }

        // For approval notifications, also notify approvers
        if ($this->notificationType === 'approval_needed') {
            $approvers = User::whereIn('role', ['approver', 'admin'])->get();
            foreach ($approvers as $approver) {
                $recipients[] = $approver;
            }
        }

        // Remove duplicates based on user ID
        $uniqueRecipients = [];
        $userIds = [];
        foreach ($recipients as $recipient) {
            if (!in_array($recipient->id, $userIds)) {
                $uniqueRecipients[] = $recipient;
                $userIds[] = $recipient->id;
            }
        }

        return $uniqueRecipients;
    }

    /**
     * Send notification to a specific recipient
     */
    private function sendNotification(User $recipient): void
    {
        $email = new TravelRequestStatusNotification(
            $this->travelRequest,
            $this->previousStatus,
            $this->notificationType
        );

        Mail::to($recipient->email)->send($email);

        Log::info('Notificação enviada com sucesso', [
            'travel_request_id' => $this->travelRequest->id,
            'recipient_email' => $recipient->email,
            'recipient_name' => $recipient->name,
            'notification_type' => $this->notificationType
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SendTravelRequestNotificationJob falhou definitivamente', [
            'travel_request_id' => $this->travelRequest->id,
            'request_number' => $this->travelRequest->request_number,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
            'timestamp' => now()
        ]);
    }
}
