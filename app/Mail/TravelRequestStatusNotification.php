<?php

namespace App\Mail;

use App\Models\TravelRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TravelRequestStatusNotification extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public TravelRequest $travelRequest,
        public string $previousStatus,
        public string $notificationType = 'status_changed'
    ) {
        //
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->getSubject();

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'emails.travel-request-status',
            with: [
                'travelRequest' => $this->travelRequest,
                'previousStatus' => $this->previousStatus,
                'notificationType' => $this->notificationType,
                'statusLabels' => $this->getStatusLabels(),
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }

    /**
     * Get the subject based on notification type and status
     */
    private function getSubject(): string
    {
        $requestNumber = $this->travelRequest->request_number;
        $destination = $this->travelRequest->destination;

        switch ($this->notificationType) {
            case 'status_changed':
                $statusLabel = $this->getStatusLabels()[$this->travelRequest->status] ?? $this->travelRequest->status;
                return "Solicitação de Viagem #{$requestNumber} - Status: {$statusLabel}";

            case 'approval_needed':
                return "Nova Solicitação de Viagem #{$requestNumber} - {$destination} - Aguardando Aprovação";

            case 'approved':
                return "✅ Solicitação de Viagem #{$requestNumber} - {$destination} - APROVADA";

            case 'cancelled':
                return "❌ Solicitação de Viagem #{$requestNumber} - {$destination} - CANCELADA";

            default:
                return "Atualização da Solicitação de Viagem #{$requestNumber} - {$destination}";
        }
    }

    /**
     * Get status labels in Portuguese
     */
    private function getStatusLabels(): array
    {
        return [
            'requested' => 'Solicitado',
            'approved' => 'Aprovado',
            'cancelled' => 'Cancelado',
        ];
    }
}
