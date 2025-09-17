@component('mail::message')
# {{ $notificationType === 'approval_needed' ? 'Nova Solicitação de Viagem' : 'Atualização da Solicitação de Viagem' }}

@if($notificationType === 'approval_needed')
Uma nova solicitação de viagem foi criada e está aguardando sua aprovação.
@elseif($notificationType === 'status_changed')
A solicitação de viagem foi atualizada com um novo status.
@endif

## Detalhes da Solicitação

@component('mail::panel')
**Número da Solicitação:** #{{ $travelRequest->request_number }}
**Solicitante:** {{ $travelRequest->requester_name }}
**Viajante:** {{ $travelRequest->traveler_name }}
**Destino:** {{ $travelRequest->destination }}
**Data de Partida:** {{ $travelRequest->departure_date->format('d/m/Y') }}
**Data de Retorno:** {{ $travelRequest->return_date->format('d/m/Y') }}
**Duração:** {{ $travelRequest->departure_date->diffInDays($travelRequest->return_date) }} dias
**Status Atual:** {{ $statusLabels[$travelRequest->status] ?? $travelRequest->status }}

@if($travelRequest->purpose)
**Propósito:** {{ $travelRequest->purpose }}
@endif

@if($travelRequest->estimated_cost)
**Custo Estimado:** R$ {{ number_format($travelRequest->estimated_cost, 2, ',', '.') }}
@endif

@if($travelRequest->approved_by && $travelRequest->approver)
**Aprovado por:** {{ $travelRequest->approver->name }}
**Data de Aprovação:** {{ $travelRequest->approved_at->format('d/m/Y H:i') }}
@endif

@if($travelRequest->approval_notes)
**Observações da Aprovação:** {{ $travelRequest->approval_notes }}
@endif
@endcomponent

@if($notificationType === 'approval_needed')
@component('mail::button', ['url' => config('app.url') . '/api/v1/travel-requests/' . $travelRequest->id])
Ver Solicitação
@endcomponent
@endif

@if($notificationType === 'status_changed' && $previousStatus !== $travelRequest->status)
**Status Anterior:** {{ $statusLabels[$previousStatus] ?? $previousStatus }}
**Status Atual:** {{ $statusLabels[$travelRequest->status] ?? $travelRequest->status }}
@endif

---

**Sistema de Gestão de Viagens Corporativas**
{{ config('app.name') }}

@component('mail::subcopy')
Este é um email automático do sistema. Por favor, não responda a este email.
Se você tiver dúvidas, entre em contato com o administrador do sistema.
@endcomponent
@endcomponent
