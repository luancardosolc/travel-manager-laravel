<?php

namespace App\Repositories\Contracts;

use App\Models\TravelRequest;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface TravelRequestRepositoryInterface
{
    public function getAll(): Collection;

    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findById(int $id): ?TravelRequest;

    public function findByRequestNumber(string $requestNumber): ?TravelRequest;

    public function create(array $data): TravelRequest;

    public function update(TravelRequest $travelRequest, array $data): TravelRequest;

    public function delete(TravelRequest $travelRequest): bool;

    public function getByUserId(int $userId): Collection;

    public function getByStatus(string $status): Collection;

    public function getByDateRange(string $startDate, string $endDate): Collection;

    public function getStatistics(int $userId = null): array;

    public function searchByDestination(string $destination): Collection;

    public function getApprovalPendingRequests(): Collection;

    public function getUserRequestsWithFilters(int $userId, array $filters = []): LengthAwarePaginator;
}