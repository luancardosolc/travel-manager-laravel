<?php

namespace App\Services;

use App\DTOs\TravelRequestDTO;
use App\Exceptions\BusinessRuleException;
use App\Jobs\SendTravelRequestNotificationJob;
use App\Models\TravelRequest;
use App\Models\User;
use App\Repositories\Contracts\TravelRequestRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class TravelRequestService
{
    public function __construct(
        private TravelRequestRepositoryInterface $repository
    ) {}

    /**
     * Cria uma nova solicitação de viagem com validação de negócio.
     */
    public function createTravelRequest(TravelRequestDTO $data, int $userId): TravelRequest
    {
        $this->validateTravelDates($data->departureDate, $data->returnDate);
        $this->checkForConflictingRequests($userId, $data->departureDate, $data->returnDate);

        $requestData = array_merge($data->toArray(), [
            'user_id' => $userId,
            'status' => TravelRequest::STATUS_REQUESTED,
        ]);

        return DB::transaction(function () use ($requestData) {
            $travelRequest = $this->repository->create($requestData);

            // Dispatch notification job for new request
            dispatch(new SendTravelRequestNotificationJob(
                $travelRequest,
                'new',
                'approval_needed'
            ));

            return $travelRequest;
        });
    }

    /**
     * Atualiza solicitação de viagem com validação.
     */
    public function updateTravelRequest(int $requestId, array $data, int $userId): TravelRequest
    {
        $travelRequest = $this->repository->findById($requestId);

        if (!$travelRequest) {
            throw new BusinessRuleException('Travel request not found');
        }

        $this->ensureUserCanModifyRequest($travelRequest, $userId);

        if ($travelRequest->status !== TravelRequest::STATUS_REQUESTED) {
            throw new BusinessRuleException('Cannot modify a travel request that is not in requested status');
        }

        if (isset($data['departure_date']) && isset($data['return_date'])) {
            $this->validateTravelDates($data['departure_date'], $data['return_date']);
            $this->checkForConflictingRequests(
                $userId,
                $data['departure_date'],
                $data['return_date'],
                $requestId
            );
        }

        return DB::transaction(function () use ($travelRequest, $data) {
            return $this->repository->update($travelRequest, $data);
        });
    }

    /**
     * Atualiza o status da solicitação de viagem com autorização e regras de negócio.
     */
    public function updateStatus(int $requestId, string $status, \App\Models\User $approver, ?string $notes = null): TravelRequest
    {
        $travelRequest = $this->repository->findById($requestId);

        if (!$travelRequest) {
            throw new BusinessRuleException('Travel request not found');
        }

        $oldStatus = $travelRequest->status;

        // Validate status transition
        $this->validateStatusTransition($travelRequest->status, $status);

        // Check authorization
        if ($status === TravelRequest::STATUS_APPROVED) {
            if (!$approver->canApproveRequests()) {
                throw new BusinessRuleException('User is not authorized to approve requests');
            }
        }

        $updateData = [
            'status' => $status,
        ];

        if ($status === TravelRequest::STATUS_APPROVED) {
            $updateData['approved_by'] = $approver->id;
            $updateData['approved_at'] = now();
            if ($notes) {
                $updateData['approval_notes'] = $notes;
            }
        }

        return DB::transaction(function () use ($travelRequest, $updateData, $oldStatus) {
            $updatedRequest = $this->repository->update($travelRequest, $updateData);

            // Dispatch notification job for status change
            dispatch(new SendTravelRequestNotificationJob(
                $updatedRequest,
                $oldStatus,
                'status_changed'
            ));

            return $updatedRequest;
        });
    }

    /**
     * Cancela solicitação de viagem com validações baseadas em políticas corporativas.
     *
     * Implementa regras progressivas de cancelamento baseadas na antecedência:
     * - Até 7 dias: cancelamento gratuito (reservas flexíveis)
     * - 2-7 dias: cancelamento com possível taxa (avaliação caso a caso)
     * - Menos de 48h: apenas emergências (duty of care corporativo)
     *
     * Baseado em práticas reais do mercado de viagens corporativas que equilibram
     * flexibilidade empresarial com controle de custos.
     *
     * @param int $requestId ID da solicitação de viagem
     * @param int $userId ID do usuário solicitando o cancelamento
     * @param string|null $reason Motivo do cancelamento (obrigatório para emergências)
     * @return TravelRequest
     * @throws BusinessRuleException
     */
    public function cancelTravelRequest(int $requestId, \App\Models\User $user, ?string $reason = null): TravelRequest
    {
        $travelRequest = $this->repository->findById($requestId);

        if (!$travelRequest) {
            throw new BusinessRuleException('Travel request not found');
        }

        // Check if cancellation is allowed, but allow emergency cancellations with reason
        if (!$travelRequest->canBeCancelled() && !$this->isEmergencyCancellation($travelRequest, $reason)) {
            $this->throwDetailedCancellationError($travelRequest);
        }

        // Users can cancel requests where they are the requester or traveler, approvers can cancel any request
        if ($travelRequest->user_id !== $user->id &&
            $travelRequest->traveler_id !== $user->id &&
            !$user->canApproveRequests()) {
            throw new BusinessRuleException('You are not authorized to cancel this request');
        }

        // Additional validation for approved requests with detailed business rules
        if ($travelRequest->status === TravelRequest::STATUS_APPROVED) {
            $this->validateCancellationOfApprovedRequest($travelRequest, $reason);
        }

        return $this->updateStatus($requestId, TravelRequest::STATUS_CANCELLED, $user, $reason);
    }

    /**
     * Obtém solicitações de viagem filtradas com consultas otimizadas.
     */
    public function getFilteredRequests(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getPaginated($filters, $perPage);
    }

    /**
     * Obtém as próprias solicitações de viagem do usuário com filtros.
     * Inclui solicitações onde o usuário é o solicitante ou o viajante.
     */
    public function getUserRequests(int $userId, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->getUserRequestsWithFilters($userId, $filters);
    }

    /**
     * Obtém solicitação de viagem por ID com verificação de autorização.
     */
    public function getTravelRequest(int $requestId, int $userId): TravelRequest
    {
        $travelRequest = $this->repository->findById($requestId);

        if (!$travelRequest) {
            throw new BusinessRuleException('Travel request not found');
        }

        $user = User::find($userId);

        // Users can see requests where they are either the requester or the traveler, or if they are approvers/admins
        if ($travelRequest->user_id !== $user->id &&
            $travelRequest->traveler_id !== $user->id &&
            !$user->canApproveRequests()) {
            throw new BusinessRuleException('You are not authorized to view this request');
        }

        return $travelRequest;
    }

    /**
     * Obtém estatísticas para o painel de controle.
     */
    public function getStatistics(int $userId = null): array
    {
        return $this->repository->getStatistics($userId);
    }

    /**
     * Obtém solicitações pendentes para aprovação.
     */
    public function getPendingApprovals(): Collection
    {
        return $this->repository->getApprovalPendingRequests();
    }

    /**
     * Exclui solicitação de viagem (exclusão lógica).
     */
    public function deleteTravelRequest(int $requestId, int $userId): bool
    {
        $travelRequest = $this->repository->findById($requestId);

        if (!$travelRequest) {
            throw new BusinessRuleException('Travel request not found');
        }

        $this->ensureUserCanModifyRequest($travelRequest, $userId);

        if ($travelRequest->status === TravelRequest::STATUS_APPROVED) {
            throw new BusinessRuleException('Cannot delete an approved travel request');
        }

        return $this->repository->delete($travelRequest);
    }

    /**
     * Métodos auxiliares privados para validação de regras de negócio
     */

    private function validateTravelDates(string $departureDate, string $returnDate): void
    {
        $departure = Carbon::parse($departureDate);
        $return = Carbon::parse($returnDate);

        if ($departure->isPast()) {
            throw new BusinessRuleException('Departure date cannot be in the past');
        }

        if ($return->lte($departure)) {
            throw new BusinessRuleException('Return date must be after departure date');
        }

        if ($departure->diffInDays($return) > 365) {
            throw new BusinessRuleException('Travel duration cannot exceed 365 days');
        }

        // Minimum advance booking (3 days)
        $minimumAdvanceDate = now()->addDays(3);
        if ($departure->lt($minimumAdvanceDate)) {
            throw new BusinessRuleException('Travel requests must be submitted at least 3 days in advance');
        }
    }

    private function isEmergencyCancellation(TravelRequest $travelRequest, ?string $reason): bool
    {
        // Emergency cancellation is allowed if:
        // 1. The request is approved
        // 2. It's within 2 days of departure
        // 3. A reason is provided
        if ($travelRequest->status === TravelRequest::STATUS_APPROVED && !empty($reason)) {
            $departure = Carbon::parse($travelRequest->departure_date);
            $daysUntilDeparture = Carbon::now()->diffInDays($departure, false);
            
            return $daysUntilDeparture < 2;
        }
        
        return false;
    }

    private function checkForConflictingRequests(int $userId, string $departureDate, string $returnDate, ?int $excludeRequestId = null): void
    {
        $userRequests = $this->repository->getByUserId($userId);

        foreach ($userRequests as $request) {
            if ($excludeRequestId && $request->id === $excludeRequestId) {
                continue;
            }

            if ($request->status === TravelRequest::STATUS_CANCELLED) {
                continue;
            }

            $existingDeparture = Carbon::parse($request->departure_date);
            $existingReturn = Carbon::parse($request->return_date);
            $newDeparture = Carbon::parse($departureDate);
            $newReturn = Carbon::parse($returnDate);

            // Check for date overlap
            if (
                ($newDeparture->between($existingDeparture, $existingReturn)) ||
                ($newReturn->between($existingDeparture, $existingReturn)) ||
                ($existingDeparture->between($newDeparture, $newReturn)) ||
                ($existingReturn->between($newDeparture, $newReturn))
            ) {
                throw new BusinessRuleException(
                    "Travel dates conflict with existing request #{$request->request_number}"
                );
            }
        }
    }

    private function validateStatusTransition(string $currentStatus, string $newStatus): void
    {
        $validTransitions = [
            TravelRequest::STATUS_REQUESTED => [
                TravelRequest::STATUS_APPROVED,
                TravelRequest::STATUS_CANCELLED,
            ],
            TravelRequest::STATUS_APPROVED => [
                TravelRequest::STATUS_CANCELLED,
            ],
            TravelRequest::STATUS_CANCELLED => [], // Cannot transition from cancelled
        ];

        if (!isset($validTransitions[$currentStatus]) ||
            !in_array($newStatus, $validTransitions[$currentStatus])) {
            throw new BusinessRuleException(
                "Cannot change status from '{$currentStatus}' to '{$newStatus}'"
            );
        }
    }

    /**
     * Valida cancelamento de solicitações aprovadas com regras progressivas.
     *
     * Implementa políticas corporativas baseadas na antecedência:
     * - Até 7 dias: cancelamento gratuito (reservas flexíveis)
     * - 2-7 dias: cancelamento com possível taxa (avaliação caso a caso)
     * - Menos de 48h: apenas emergências (duty of care corporativo)
     *
     * Baseado em práticas reais do mercado que seguem a regra das 24h para voos
     * e políticas flexíveis para hotéis, adaptadas para o contexto corporativo.
     *
     * @param TravelRequest $travelRequest
     * @param string|null $reason
     * @throws BusinessRuleException
     */
    private function validateCancellationOfApprovedRequest(TravelRequest $travelRequest, ?string $reason = null): void
    {
        $departure = Carbon::parse($travelRequest->departure_date);
        $hoursUntilDeparture = $departure->diffInHours(now());
        $daysUntilDeparture = $departure->diffInDays(now());

        // Menos de 48h: apenas emergências (duty of care corporativo)
        if ($hoursUntilDeparture < 48) {
            if (empty($reason)) {
                throw new BusinessRuleException(
                    'Emergency cancellation requires a detailed reason. ' .
                    'Please provide justification for this last-minute cancellation.'
                );
            }

            // Log para auditoria de emergências
            Log::warning('Emergency travel cancellation', [
                'request_id' => $travelRequest->id,
                'request_number' => $travelRequest->request_number,
                'hours_until_departure' => $hoursUntilDeparture,
                'reason' => $reason,
                'departure_date' => $travelRequest->departure_date,
                'destination' => $travelRequest->destination
            ]);

            // Para emergências, permitir mas com alerta
            return;
        }

        // 2-7 dias: cancelamento com possível taxa (avaliação caso a caso)
        if ($daysUntilDeparture < 7 && $daysUntilDeparture >= 2) {
            // Log para análise de custos
            Log::info('Travel cancellation with potential fees', [
                'request_id' => $travelRequest->id,
                'request_number' => $travelRequest->request_number,
                'days_until_departure' => $daysUntilDeparture,
                'category' => 'FLEXIBLE'
            ]);

            // Permitir cancelamento mas alertar sobre possíveis taxas
            return;
        }

        // Mais de 7 dias: cancelamento gratuito (reservas flexíveis)
        Log::info('Free travel cancellation', [
            'request_id' => $travelRequest->id,
            'request_number' => $travelRequest->request_number,
            'days_until_departure' => $daysUntilDeparture,
            'category' => 'FREE'
        ]);
    }

    /**
     * Lança erro detalhado baseado na categoria de cancelamento.
     *
     * Fornece mensagens específicas baseadas nas regras de negócio implementadas,
     * ajudando o usuário a entender por que o cancelamento não é permitido.
     *
     * @param TravelRequest $travelRequest
     * @throws BusinessRuleException
     */
    private function throwDetailedCancellationError(TravelRequest $travelRequest): void
    {
        if ($travelRequest->status === TravelRequest::STATUS_CANCELLED) {
            throw new BusinessRuleException(
                'This travel request has already been cancelled and cannot be cancelled again.'
            );
        }

        if ($travelRequest->status === TravelRequest::STATUS_APPROVED) {
            $departure = Carbon::parse($travelRequest->departure_date);
            $daysUntilDeparture = Carbon::now()->diffInDays($departure, false);

            if ($daysUntilDeparture < 2) {
                throw new BusinessRuleException(
                    'Emergency cancellation only: This travel request is within 2 days of departure. ' .
                    'Please contact your manager or HR for emergency cancellation procedures. ' .
                    'Regular cancellations are not allowed within 2 days to avoid last-minute costs.'
                );
            }
        }

        throw new BusinessRuleException(
            'This travel request cannot be cancelled due to current business rules.'
        );
    }

    private function ensureUserCanModifyRequest(TravelRequest $travelRequest, int $userId): void
    {
        $user = User::find($userId);

        // Admins can modify any travel request
        if ($user && $user->isAdmin()) {
            return;
        }

        // Regular users can only modify requests they created
        if ($travelRequest->user_id !== $userId) {
            throw new BusinessRuleException('You can only modify travel requests you created');
        }
    }
}
