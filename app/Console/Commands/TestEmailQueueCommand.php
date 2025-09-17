<?php

namespace App\Console\Commands;

use App\Jobs\TestEmailJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class TestEmailQueueCommand extends Command
{
    protected $signature = 'test:email-queue {email} {--subject=}';
    protected $description = 'Testa o envio de email através do sistema de filas';

    public function handle()
    {
        $email = $this->argument('email');
        $subject = $this->option('subject') ?: 'Teste de Email via Queue - ' . now()->format('d/m/Y H:i:s');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('❌ Email inválido fornecido.');
            return 1;
        }

        $this->info('🧪 Iniciando teste de email via queue...');
        $this->line('');
        $this->info('📋 Configurações atuais:');
        $this->line("   • Queue Driver: " . config('queue.default'));
        $this->line("   • Mail Driver: " . config('mail.default'));
        $this->line("   • Email destino: {$email}");
        $this->line("   • Assunto: {$subject}");
        $this->line('');

        try {
            Log::info('Iniciando teste de email via queue', [
                'email' => $email,
                'subject' => $subject,
                'queue_driver' => config('queue.default'),
                'mail_driver' => config('mail.default'),
                'timestamp' => now()
            ]);

            $job = new TestEmailJob($email, $subject);
            dispatch($job);

            $this->info('✅ Job despachado com sucesso para a fila!');
            $this->line('');
            $this->info('📊 Próximos passos:');
            $this->line('   1. Verifique os logs da aplicação');
            $this->line('   2. Verifique os logs do container de queue');
            $this->line('   3. Verifique sua caixa de entrada no Mailtrap');
            $this->line('   4. Execute: docker logs travel-manager-queue --tail 20');
            $this->line('');
            $this->info('🔧 Comandos úteis para monitoramento:');
            $this->line('   • Ver logs do queue: docker logs travel-manager-queue --tail 20');
            $this->line('   • Ver logs da app: docker logs travel-manager-app --tail 20');
            $this->line('   • Processar jobs manualmente: docker exec travel-manager-queue php artisan queue:work --once');
            $this->line('   • Ver jobs na fila: docker exec travel-manager-app php artisan queue:monitor');

            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Erro ao despachar o job: ' . $e->getMessage());
            Log::error('Erro ao despachar TestEmailJob', [
                'email' => $email,
                'subject' => $subject,
                'error' => $e->getMessage(),
                'timestamp' => now()
            ]);
            return 1;
        }
    }
}
