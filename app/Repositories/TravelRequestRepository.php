<?php

namespace App\Repositories;

use App\Models\TravelRequest;
use App\Repositories\Contracts\TravelRequestRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class TravelRequestRepository implements TravelRequestRepositoryInterface
{
    public function __construct(
        protected TravelRequest $model
    ) {}

    public function getAll(): Collection
    {
        return Cache::tags(['travel_requests', 'all'])
            ->remember(
                'travel_requests_all',
                now()->addMinutes(15),
                fn () => $this->model->with(['user:id,name,email', 'traveler:id,name,email', 'approver:id,name,email'])
                    ->orderBy('created_at', 'desc')
                    ->get()
            );
    }

    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->query()
            ->with(['user:id,name,email', 'traveler:id,name,email', 'approver:id,name,email']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function findById(int $id): ?TravelRequest
    {
        return Cache::tags(['travel_requests', 'individual'])
            ->remember(
                "travel_request_{$id}",
                now()->addMinutes(30),
                fn () => $this->model->with(['user', 'traveler', 'approver'])->find($id)
            );
    }

    public function findByRequestNumber(string $requestNumber): ?TravelRequest
    {
        return $this->model->where('request_number', $requestNumber)
            ->with(['user', 'traveler', 'approver'])
            ->first();
    }

    public function create(array $data): TravelRequest
    {
        $travelRequest = $this->model->create($data);

        // Clear cache with tags for efficient invalidation
        Cache::tags(['travel_requests'])->flush();
        Cache::tags(['user_' . $data['user_id']])->flush();
        Cache::tags(['stats'])->flush();

        return $travelRequest->load(['user', 'traveler', 'approver']);
    }

    public function update(TravelRequest $travelRequest, array $data): TravelRequest
    {
        $travelRequest->update($data);

        // Clear cache with tags for efficient invalidation
        Cache::tags(['travel_requests'])->flush();
        Cache::tags(['user_' . $travelRequest->user_id])->flush();
        Cache::tags(['stats'])->flush();

        return $travelRequest->fresh(['user', 'traveler', 'approver']);
    }

    public function delete(TravelRequest $travelRequest): bool
    {
        $result = $travelRequest->delete();

        if ($result) {
            // Clear cache with tags for efficient invalidation
            Cache::tags(['travel_requests'])->flush();
            Cache::tags(['user_' . $travelRequest->user_id])->flush();
            Cache::tags(['stats'])->flush();
        }

        return $result;
    }

    public function getByUserId(int $userId): Collection
    {
        return Cache::tags(['travel_requests', 'user_' . $userId])
            ->remember(
                "user_{$userId}_travel_requests",
                now()->addMinutes(15),
                fn () => $this->model->where('user_id', $userId)
                    ->with(['traveler:id,name,email', 'approver:id,name,email'])
                    ->orderBy('created_at', 'desc')
                    ->get()
            );
    }

    public function getByStatus(string $status): Collection
    {
        return $this->model->where('status', $status)
            ->with(['user:id,name,email', 'traveler:id,name,email', 'approver:id,name,email'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getByDateRange(string $startDate, string $endDate): Collection
    {
        return $this->model->whereBetween('departure_date', [$startDate, $endDate])
            ->with(['user:id,name,email', 'traveler:id,name,email', 'approver:id,name,email'])
            ->orderBy('departure_date', 'asc')
            ->get();
    }

    public function getStatistics(int $userId = null): array
    {
        $cacheKey = $userId ? "stats_user_{$userId}" : 'stats_all';

        return Cache::tags(['stats', $userId ? 'user_' . $userId : 'global'])
            ->remember($cacheKey, now()->addMinutes(5), function () use ($userId) {
                $query = $this->model->query();

                if ($userId) {
                    $query->where('user_id', $userId);
                }

                $baseStats = [
                    'total' => $query->count(),
                    'pending' => $query->clone()->where('status', TravelRequest::STATUS_REQUESTED)->count(),
                    'approved' => $query->clone()->where('status', TravelRequest::STATUS_APPROVED)->count(),
                    'cancelled' => $query->clone()->where('status', TravelRequest::STATUS_CANCELLED)->count(),
                ];

                $monthlyStats = $query->clone()
                    ->selectRaw('MONTH(created_at) as month, COUNT(*) as count')
                    ->whereYear('created_at', now()->year)
                    ->groupBy('month')
                    ->pluck('count', 'month')
                    ->toArray();

                $topDestinations = $query->clone()
                    ->selectRaw('destination, COUNT(*) as count')
                    ->groupBy('destination')
                    ->orderBy('count', 'desc')
                    ->limit(10)
                    ->pluck('count', 'destination')
                    ->toArray();

                return array_merge($baseStats, [
                    'monthly_requests' => $monthlyStats,
                    'top_destinations' => $topDestinations,
                ]);
            });
    }

    public function searchByDestination(string $destination): Collection
    {
        return $this->model->where('destination', 'LIKE', "%{$destination}%")
            ->with(['user:id,name,email', 'approver:id,name,email'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getApprovalPendingRequests(): Collection
    {
        return $this->model->where('status', TravelRequest::STATUS_REQUESTED)
            ->with(['user:id,name,email'])
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function getUserRequestsWithFilters(int $userId, array $filters = []): LengthAwarePaginator
    {
        $query = $this->model->query()
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                  ->orWhere('traveler_id', $userId);
            })
            ->with(['user:id,name,email', 'traveler:id,name,email', 'approver:id,name,email']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')
            ->paginate($filters['per_page'] ?? 15);
    }

    protected function applyFilters($query, array $filters): void
    {
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['destination'])) {
            $query->where('destination', 'LIKE', "%{$filters['destination']}%");
        }

        if (!empty($filters['departure_date_from'])) {
            $query->where('departure_date', '>=', $filters['departure_date_from']);
        }

        if (!empty($filters['departure_date_to'])) {
            $query->where('departure_date', '<=', $filters['departure_date_to']);
        }

        if (!empty($filters['return_date_from'])) {
            $query->where('return_date', '>=', $filters['return_date_from']);
        }

        if (!empty($filters['return_date_to'])) {
            $query->where('return_date', '<=', $filters['return_date_to']);
        }

        if (!empty($filters['created_date_from'])) {
            $query->where('created_at', '>=', $filters['created_date_from']);
        }

        if (!empty($filters['created_date_to'])) {
            $query->where('created_at', '<=', $filters['created_date_to']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (!empty($filters['traveler_id'])) {
            $query->where('traveler_id', $filters['traveler_id']);
        }
    }
}
