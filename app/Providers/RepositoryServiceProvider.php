<?php

namespace App\Providers;

use App\Repositories\Contracts\TravelRequestRepositoryInterface;
use App\Repositories\TravelRequestRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public array $bindings = [
        TravelRequestRepositoryInterface::class => TravelRequestRepository::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        //
    }
}
