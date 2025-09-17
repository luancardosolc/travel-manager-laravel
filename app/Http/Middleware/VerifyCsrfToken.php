<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // API routes - exclude from CSRF verification
        'api/*',

        // Swagger/OpenAPI documentation routes
        'api/documentation*',

        // Health check endpoints
        'health',
        'up',

        // Webhook endpoints (if any)
        'webhooks/*',

        // Any other routes that should be excluded
        // Add specific routes here as needed
    ];
}
