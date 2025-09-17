<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TravelRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'traveler_id',
        'request_number',
        'requester_name',
        'traveler_name',
        'destination',
        'departure_date',
        'return_date',
        'status',
        'purpose',
        'notes',
        'estimated_cost',
        'accommodation_preference',
        'transport_preference',
        'approved_by',
        'approved_at',
        'approval_notes',
    ];

    protected $casts = [
        'departure_date' => 'date:Y-m-d',
        'return_date' => 'date:Y-m-d',
        'approved_at' => 'datetime',
        'estimated_cost' => 'decimal:2',
    ];

    protected $dates = ['deleted_at'];

    public const STATUS_REQUESTED = 'requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_CANCELLED = 'cancelled';

    public static function getStatuses(): array
    {
        return [
            self::STATUS_REQUESTED,
            self::STATUS_APPROVED,
            self::STATUS_CANCELLED,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function traveler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traveler_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected function duration(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->departure_date?->diffInDays($this->return_date) ?? 0
        );
    }

    protected function destination(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => ucwords(strtolower($value))
        );
    }

    protected function isApproved(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status === self::STATUS_APPROVED
        );
    }

    protected function isCancelled(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status === self::STATUS_CANCELLED
        );
    }

    protected function isPending(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status === self::STATUS_REQUESTED
        );
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeByDestination(Builder $query, string $destination): Builder
    {
        return $query->where('destination', 'LIKE', "%{$destination}%");
    }

    public function scopeTravelDateFrom(Builder $query, string $date): Builder
    {
        return $query->where('departure_date', '>=', $date);
    }

    public function scopeTravelDateTo(Builder $query, string $date): Builder
    {
        return $query->where('return_date', '<=', $date);
    }

    public function scopeCreatedDateFrom(Builder $query, string $date): Builder
    {
        return $query->where('created_at', '>=', $date);
    }

    public function scopeCreatedDateTo(Builder $query, string $date): Builder
    {
        return $query->where('created_at', '<=', $date);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForTraveler(Builder $query, int $travelerId): Builder
    {
        return $query->where('traveler_id', $travelerId);
    }

    public function scopeForUserOrTraveler(Builder $query, int $userId): Builder
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('user_id', $userId)
              ->orWhere('traveler_id', $userId);
        });
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_REQUESTED);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    /**
     * Determina se uma solicitação de viagem pode ser cancelada.
     *
     * Baseado em políticas corporativas de cancelamento que seguem as práticas do mercado:
     * - Solicitações pendentes: sempre podem ser canceladas
     * - Solicitações aprovadas: seguem regras progressivas baseadas na antecedência
     *
     * Regras de cancelamento para pedidos aprovados:
     * - Até 7 dias antes: cancelamento gratuito (políticas flexíveis)
     * - 2-7 dias antes: cancelamento com possível taxa (avaliação caso a caso)
     * - Menos de 48h: apenas emergências com documentação obrigatória
     *
     * @return bool
     */
    public function canBeCancelled(): bool
    {
        // Solicitações pendentes sempre podem ser canceladas
        if ($this->status === self::STATUS_REQUESTED) {
            return true;
        }

        // Solicitações já canceladas não podem ser canceladas novamente
        if ($this->status === self::STATUS_CANCELLED) {
            return false;
        }

        // Para solicitações aprovadas, verificar regras de antecedência
        if ($this->status === self::STATUS_APPROVED) {
            return $this->canCancelApprovedRequest();
        }

        return false;
    }

    /**
     * Verifica se uma solicitação aprovada pode ser cancelada baseado na antecedência.
     *
     * Implementa regras progressivas baseadas em políticas corporativas:
     * - Até 7 dias: cancelamento gratuito (reservas flexíveis)
     * - 2-7 dias: cancelamento com possível taxa (avaliação caso a caso)
     * - Menos de 48h: apenas emergências (duty of care corporativo)
     *
     * @return bool
     */
    private function canCancelApprovedRequest(): bool
    {
        $departure = \Carbon\Carbon::parse($this->departure_date);
        $daysUntilDeparture = \Carbon\Carbon::now()->diffInDays($departure, false);

        // Menos de 2 dias: apenas emergências (duty of care corporativo)
        if ($daysUntilDeparture < 2) {
            return false; // Requer processo especial de emergência
        }

        // Mais de 2 dias: pode ser cancelado (com possíveis taxas)
        return true;
    }

    /**
     * Obtém a categoria de cancelamento baseada na antecedência.
     *
     * Categorias baseadas em políticas corporativas reais:
     * - FREE: Até 7 dias (cancelamento gratuito)
     * - FLEXIBLE: 2-7 dias (cancelamento com possível taxa)
     * - RESTRICTED: Menos de 48h (apenas emergências)
     *
     * @return string
     */
    public function getCancellationCategory(): string
    {
        if ($this->status !== self::STATUS_APPROVED) {
            return 'NOT_APPLICABLE';
        }

        $departure = \Carbon\Carbon::parse($this->departure_date);
        $daysUntilDeparture = \Carbon\Carbon::now()->diffInDays($departure, false);

        if ($daysUntilDeparture >= 7) {
            return 'FREE'; // Cancelamento gratuito
        } elseif ($daysUntilDeparture >= 2) {
            return 'FLEXIBLE'; // Cancelamento com possível taxa
        } else {
            return 'RESTRICTED'; // Apenas emergências
        }
    }

    public function canBeApproved(): bool
    {
        return $this->status === self::STATUS_REQUESTED;
    }

    public function generateRequestNumber(): string
    {
        $year = \Carbon\Carbon::now()->year;
        $lastRequest = self::whereYear('created_at', $year)
            ->latest('id')
            ->first();

        $nextNumber = $lastRequest ?
            intval(substr($lastRequest->request_number, -4)) + 1 :
            1;

        return 'TR-' . $year . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($travelRequest) {
            if (!$travelRequest->request_number) {
                $travelRequest->request_number = $travelRequest->generateRequestNumber();
            }
        });
    }
}
