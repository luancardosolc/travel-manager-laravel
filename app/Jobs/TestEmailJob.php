<?php

namespace App\Jobs;

use App\Mail\TestEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TestEmailJob implements ShouldQueue
{
    use Queueable;

    public $timeout = 60;
    public $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $to,
        public string $subject = 'Teste de Email via Queue'
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('TestEmailJob iniciado', [
            'to' => $this->to,
            'subject' => $this->subject,
            'timestamp' => now()
        ]);

        try {
            Mail::to($this->to)->send(new TestEmail($this->subject));
            
            Log::info('TestEmailJob executado com sucesso', [
                'to' => $this->to,
                'subject' => $this->subject,
                'timestamp' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('Erro ao enviar email no TestEmailJob', [
                'to' => $this->to,
                'subject' => $this->subject,
                'error' => $e->getMessage(),
                'timestamp' => now()
            ]);
            
            throw $e;
        }
    }
}