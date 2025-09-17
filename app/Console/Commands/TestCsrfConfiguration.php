<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

class TestCsrfConfiguration extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'csrf:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test CSRF configuration and show exempt routes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Testing CSRF Configuration...');

        // Get CSRF middleware instance
        $csrfMiddleware = app(\App\Http\Middleware\VerifyCsrfToken::class);

        // Get exempt routes using reflection
        $reflection = new \ReflectionClass($csrfMiddleware);
        $exceptProperty = $reflection->getProperty('except');
        $exceptProperty->setAccessible(true);
        $exemptRoutes = $exceptProperty->getValue($csrfMiddleware);

        $this->info('📋 CSRF Exempt Routes:');
        foreach ($exemptRoutes as $route) {
            $this->line("   - {$route}");
        }

        // Test specific routes
        $testRoutes = [
            'api/v1/auth/login',
            'api/documentation',
            'health',
            'up'
        ];

        $this->info('🧪 Testing route exemptions:');
        foreach ($testRoutes as $route) {
            $isExempt = $this->isRouteExempt($route, $exemptRoutes);
            $status = $isExempt ? '✅ EXEMPT' : '❌ NOT EXEMPT';
            $this->line("   {$route}: {$status}");
        }

        // Check Sanctum configuration
        $this->info('🔐 Sanctum Configuration:');
        $statefulDomains = config('sanctum.stateful');
        $this->line("   Stateful Domains: " . implode(', ', $statefulDomains));

        $this->info('✅ CSRF configuration test completed!');

        return 0;
    }

    /**
     * Check if a route is exempt from CSRF verification
     */
    private function isRouteExempt(string $route, array $exemptRoutes): bool
    {
        foreach ($exemptRoutes as $exemptRoute) {
            if (fnmatch($exemptRoute, $route)) {
                return true;
            }
        }
        return false;
    }
}
