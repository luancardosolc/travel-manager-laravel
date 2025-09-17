<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Os mapeamentos de modelo para política da aplicação.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Registra quaisquer serviços de autenticação / autorização.
     */
    public function boot(): void
    {
        // Define gate for approving travel requests
        Gate::define('approve-travel-requests', function ($user) {
            return $user->canApproveRequests();
        });

        // Define gate for managing users
        Gate::define('manage-users', function ($user) {
            return $user->canManageUsers();
        });
    }
}
