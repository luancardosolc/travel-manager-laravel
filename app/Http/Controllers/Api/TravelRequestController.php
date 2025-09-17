<?php

namespace App\Http\Controllers\Api;

use App\DTOs\TravelRequestDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\FilterTravelRequestRequest;
use App\Http\Requests\StoreTravelRequestRequest;
use App\Http\Requests\UpdateTravelRequestRequest;
use App\Http\Resources\TravelRequestCollection;
use App\Http\Resources\TravelRequestResource;
use App\Services\TravelRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

class TravelRequestController extends Controller
{
    public function __construct(
        private TravelRequestService $travelRequestService
    ) {}

    /**
     * Exibe uma lista de solicitações de viagem com filtros avançados.
     *
     * Permite filtrar solicitações de viagem por múltiplos critérios:
     * - Status da solicitação
     * - Destino (busca parcial)
     * - Período de datas de viagem (partida e retorno)
     * - Período de criação da solicitação
     * - Usuário solicitante (apenas para aprovadores)
     *
     * @OA\Get(
     *     path="/api/v1/travel-requests",
     *     summary="Obter lista de solicitações de viagem com filtros",
     *     description="Lista solicitações de viagem com filtros avançados por período, destino e status. Usuários comuns veem apenas suas próprias solicitações, aprovadores veem todas.",
     *     tags={"Solicitações de Viagem"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filtrar por status da solicitação",
     *         @OA\Schema(type="string", enum={"requested","approved","cancelled"})
     *     ),
     *     @OA\Parameter(
     *         name="destination",
     *         in="query",
     *         description="Filtrar por destino (busca parcial, case-insensitive)",
     *         @OA\Schema(type="string", example="Nova York")
     *     ),
     *     @OA\Parameter(
     *         name="departure_date_from",
     *         in="query",
     *         description="Filtrar por data de partida a partir de (formato: YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2024-01-01")
     *     ),
     *     @OA\Parameter(
     *         name="departure_date_to",
     *         in="query",
     *         description="Filtrar por data de partida até (formato: YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2024-12-31")
     *     ),
     *     @OA\Parameter(
     *         name="return_date_from",
     *         in="query",
     *         description="Filtrar por data de retorno a partir de (formato: YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2024-01-01")
     *     ),
     *     @OA\Parameter(
     *         name="return_date_to",
     *         in="query",
     *         description="Filtrar por data de retorno até (formato: YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2024-12-31")
     *     ),
     *     @OA\Parameter(
     *         name="created_date_from",
     *         in="query",
     *         description="Filtrar por data de criação da solicitação a partir de (formato: YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2024-01-01")
     *     ),
     *     @OA\Parameter(
     *         name="created_date_to",
     *         in="query",
     *         description="Filtrar por data de criação da solicitação até (formato: YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2024-12-31")
     *     ),
     *     @OA\Parameter(
     *         name="user_id",
     *         in="query",
     *         description="Filtrar por ID do usuário solicitante (apenas para aprovadores)",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Número de itens por página (máximo: 100)",
     *         @OA\Schema(type="integer", default=15, maximum=100)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Lista de solicitações de viagem filtradas",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object"),
     *             @OA\Property(property="meta", type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="last_page", type="integer", example=5),
     *                 @OA\Property(property="per_page", type="integer", example=15),
     *                 @OA\Property(property="total", type="integer", example=67),
     *                 @OA\Property(property="from", type="integer", example=1),
     *                 @OA\Property(property="to", type="integer", example=15)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Erro de validação nos parâmetros de filtro",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="The given data was invalid."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function index(FilterTravelRequestRequest $request): JsonResponse
    {
        $filters = $request->getValidatedFilters();
        $perPage = (int) ($request->validated()['per_page'] ?? 15);
        $user = $request->user();

        // Users can only see their own requests unless they are approvers/admins
        if (!$user->canApproveRequests()) {
            $travelRequests = $this->travelRequestService->getUserRequests($user->id, $filters);
        } else {
            $travelRequests = $this->travelRequestService->getFilteredRequests($filters, $perPage);
        }

        return response()->json([
            'success' => true,
            'data' => new TravelRequestCollection($travelRequests),
            'meta' => [
                'current_page' => $travelRequests->currentPage(),
                'last_page' => $travelRequests->lastPage(),
                'per_page' => $travelRequests->perPage(),
                'total' => $travelRequests->total(),
                'from' => $travelRequests->firstItem(),
                'to' => $travelRequests->lastItem(),
            ]
        ]);
    }

    /**
     * Armazena uma nova solicitação de viagem.
     *
     * Cria uma nova solicitação de viagem com o seguinte comportamento:
     *
     * - user_id: Definido automaticamente como o usuário autenticado (solicitante)
     * - traveler_id: Opcional. Se fornecido, deve ser um ID de usuário válido. Se não fornecido, padrão é o solicitante
     * - requester_name: Definido automaticamente como o nome do usuário autenticado
     * - traveler_name: Recuperado automaticamente do banco de dados baseado no traveler_id
     *
     * Exemplos:
     * - Auto-solicitação: Envie apenas destino, datas, propósito (viajante = solicitante)
     * - Solicitação para outros: Envie destino, datas, propósito + traveler_id (viajante ≠ solicitante)
     *
     * @OA\Post(
     *     path="/api/v1/travel-requests",
     *     summary="Criar uma nova solicitação de viagem",
     *     tags={"Solicitações de Viagem"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"destination","departure_date","return_date"},
     *             @OA\Property(property="destination", type="string", example="Nova York"),
     *             @OA\Property(property="departure_date", type="string", format="date", example="2024-02-15"),
     *             @OA\Property(property="return_date", type="string", format="date", example="2024-02-20"),
     *             @OA\Property(property="traveler_id", type="integer", example=2, description="ID do usuário que viajará. Deve ser um ID de usuário válido que existe no sistema. Se não fornecido, o solicitante será o viajante."),
     *             @OA\Property(property="purpose", type="string", example="Reunião de negócios")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Solicitação de viagem criada com sucesso",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Solicitação de viagem criada com sucesso"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Erro de validação"),
     *     @OA\Response(response=404, description="Viajante não encontrado (traveler_id inválido)")
     * )
     */
    public function store(StoreTravelRequestRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        // Se não especificado, o viajante é o próprio solicitante
        $travelerId = $validated['traveler_id'] ?? $user->id;

        // Buscar dados do viajante
        $traveler = \App\Models\User::find($travelerId);
        if (!$traveler) {
            return response()->json([
                'success' => false,
                'message' => 'Traveler not found',
            ], 404);
        }
        $travelerName = $traveler->name;

        $dto = TravelRequestDTO::fromRequest(array_merge($validated, [
            'user_id' => $user->id,
            'traveler_id' => $travelerId,
            'requester_name' => $user->name,
            'traveler_name' => $travelerName,
        ]));

        $travelRequest = $this->travelRequestService->createTravelRequest($dto, $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Travel request created successfully',
            'data' => new TravelRequestResource($travelRequest),
        ], 201);
    }

    /**
     * Exibe a solicitação de viagem especificada.
     *
     * @OA\Get(
     *     path="/api/v1/travel-requests/{id}",
     *     summary="Obter uma solicitação de viagem específica",
     *     tags={"Solicitações de Viagem"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID da solicitação de viagem",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Detalhes da solicitação de viagem",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Solicitação de viagem não encontrada")
     * )
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $travelRequest = $this->travelRequestService->getTravelRequest($id, $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => new TravelRequestResource($travelRequest),
        ]);
    }

    /**
     * Atualiza a solicitação de viagem especificada.
     *
     * @OA\Put(
     *     path="/api/v1/travel-requests/{id}",
     *     summary="Atualizar uma solicitação de viagem",
     *     tags={"Solicitações de Viagem"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID da solicitação de viagem",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="destination", type="string", example="Nova York"),
     *             @OA\Property(property="departure_date", type="string", format="date", example="2024-02-15"),
     *             @OA\Property(property="return_date", type="string", format="date", example="2024-02-20"),
     *             @OA\Property(property="purpose", type="string", example="Reunião de negócios")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Solicitação de viagem atualizada com sucesso",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Solicitação de viagem atualizada com sucesso"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Solicitação de viagem não encontrada"),
     *     @OA\Response(response=422, description="Erro de validação")
     * )
     */
    public function update(UpdateTravelRequestRequest $request, int $id): JsonResponse
    {
        $travelRequest = $this->travelRequestService->updateTravelRequest(
            $id,
            $request->validated(),
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Travel request updated successfully',
            'data' => new TravelRequestResource($travelRequest),
        ]);
    }

    /**
     * Remove a solicitação de viagem especificada.
     *
     * @OA\Delete(
     *     path="/api/v1/travel-requests/{id}",
     *     summary="Excluir uma solicitação de viagem",
     *     tags={"Solicitações de Viagem"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID da solicitação de viagem",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Solicitação de viagem excluída com sucesso",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Solicitação de viagem excluída com sucesso")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Solicitação de viagem não encontrada")
     * )
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->travelRequestService->deleteTravelRequest($id, $request->user()->id);

        return response()->json([
            'success' => true,
            'message' => 'Travel request deleted successfully',
        ]);
    }

    /**
     * Aprova uma solicitação de viagem.
     *
     * @OA\Patch(
     *     path="/api/v1/travel-requests/{id}/approve",
     *     summary="Aprovar uma solicitação de viagem",
     *     tags={"Solicitações de Viagem"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID da solicitação de viagem",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="notes", type="string", example="Aprovado para reunião de negócios")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Solicitação de viagem aprovada com sucesso",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Solicitação de viagem aprovada com sucesso"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Solicitação de viagem não encontrada"),
     *     @OA\Response(response=403, description="Não autorizado - apenas aprovadores podem aprovar solicitações")
     * )
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'notes' => 'sometimes|string|max:1000',
        ]);

        $travelRequest = $this->travelRequestService->updateStatus(
            $id,
            'approved',
            $request->user(),
            $request->input('notes')
        );

        return response()->json([
            'success' => true,
            'message' => 'Travel request approved successfully',
            'data' => new TravelRequestResource($travelRequest),
        ]);
    }

    /**
     * Cancela uma solicitação de viagem com regras progressivas baseadas em políticas corporativas.
     *
     * **Regras de Cancelamento Implementadas:**
     *
     * **Para Solicitações Pendentes (requested):**
     * - ✅ Cancelamento sempre permitido (sem custos)
     *
     * **Para Solicitações Aprovadas (approved):**
     * - **Até 7 dias antes:** Cancelamento gratuito (reservas flexíveis)
     * - **2-7 dias antes:** Cancelamento com possível taxa (avaliação caso a caso)
     * - **Menos de 48h:** Apenas emergências (duty of care corporativo)
     *
     * **Políticas Baseadas no Mercado Real:**
     * - Seguem a regra das 24h para voos (adaptada para 48h no contexto corporativo)
     * - Políticas flexíveis para hotéis (até 7 dias)
     * - Duty of care corporativo para emergências
     *
     * **Autorização:**
     * - Solicitante (quem criou o pedido)
     * - Viajante (quem vai viajar)
     * - Aprovadores (podem cancelar qualquer pedido)
     *
     * @OA\Patch(
     *     path="/api/v1/travel-requests/{id}/cancel",
     *     summary="Cancelar uma solicitação de viagem",
     *     description="Cancela uma solicitação de viagem seguindo regras progressivas baseadas na antecedência. Para emergências (menos de 48h), o motivo é obrigatório.",
     *     tags={"Solicitações de Viagem"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID da solicitação de viagem",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=false,
     *         description="Motivo do cancelamento (obrigatório para emergências - menos de 48h)",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="reason",
     *                 type="string",
     *                 example="Reunião de negócios cancelada",
     *                 description="Motivo do cancelamento. Obrigatório para cancelamentos de emergência (menos de 48h da partida)."
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Solicitação de viagem cancelada com sucesso",
     *         @OA\JsonContent(
     *             allOf={
     *                 @OA\Schema(ref="#/components/schemas/SuccessResponse"),
     *                 @OA\Schema(
     *                     @OA\Property(property="data", ref="#/components/schemas/TravelRequest")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Erro de regra de negócio",
     *         @OA\JsonContent(
     *             allOf={
     *                 @OA\Schema(ref="#/components/schemas/ErrorResponse"),
     *                 @OA\Schema(
     *                     @OA\Property(property="message", type="string", example="Emergency cancellation requires a detailed reason. Please provide justification for this last-minute cancellation.")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Solicitação de viagem não encontrada",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Não autorizado para cancelar esta solicitação",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'reason' => 'sometimes|string|max:1000',
        ]);

        $travelRequest = $this->travelRequestService->cancelTravelRequest(
            $id,
            $request->user(),
            $request->input('reason')
        );

        return response()->json([
            'success' => true,
            'message' => 'Travel request cancelled successfully',
            'data' => new TravelRequestResource($travelRequest),
        ]);
    }


    /**
     * Obtém as políticas de cancelamento implementadas no sistema.
     *
     * Retorna as regras progressivas de cancelamento baseadas em políticas corporativas
     * que seguem as práticas reais do mercado de viagens.
     *
     * @OA\Get(
     *     path="/api/v1/travel-requests/cancellation-policies",
     *     summary="Obter políticas de cancelamento",
     *     description="Retorna as regras progressivas de cancelamento implementadas no sistema, baseadas em políticas corporativas reais do mercado de viagens.",
     *     tags={"Solicitações de Viagem"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Políticas de cancelamento obtidas com sucesso",
     *         @OA\JsonContent(
     *             allOf={
     *                 @OA\Schema(ref="#/components/schemas/SuccessResponse"),
     *                 @OA\Schema(
     *                     @OA\Property(property="data", ref="#/components/schemas/CancellationPolicy")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Não autenticado",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getCancellationPolicies(): JsonResponse
    {
        $policies = [
            'rules' => [
                'requested' => [
                    'can_cancel' => true,
                    'cost' => 'Gratuito',
                    'description' => 'Cancelamento sempre permitido (sem custos)'
                ],
                'approved' => [
                    'free_cancellation' => [
                        'timeframe' => 'Até 7 dias antes da partida',
                        'cost' => 'Gratuito',
                        'category' => 'FREE',
                        'description' => 'Reservas flexíveis permitem cancelamento sem taxa'
                    ],
                    'flexible_cancellation' => [
                        'timeframe' => '2-7 dias antes da partida',
                        'cost' => 'Possível taxa',
                        'category' => 'FLEXIBLE',
                        'description' => 'Avaliação caso a caso'
                    ],
                    'emergency_cancellation' => [
                        'timeframe' => 'Menos de 48 horas antes da partida',
                        'cost' => 'Apenas emergências',
                        'category' => 'RESTRICTED',
                        'description' => 'Duty of care corporativo - motivo obrigatório'
                    ]
                ]
            ],
            'authorization' => [
                'requester' => 'Quem criou o pedido',
                'traveler' => 'Quem vai viajar',
                'approvers' => 'Podem cancelar qualquer pedido'
            ],
            'market_basis' => [
                'flight_rule' => 'Regra das 24h para voos (adaptada para 48h no contexto corporativo)',
                'hotel_policy' => 'Políticas flexíveis para hotéis (até 7 dias para cancelamento gratuito)',
                'duty_of_care' => 'Duty of care corporativo para emergências'
            ]
        ];

        return response()->json([
            'success' => true,
            'message' => 'Cancellation policies retrieved successfully',
            'data' => $policies
        ]);
    }

    /**
     * Obtém estatísticas para o painel de controle.
     *
     * @OA\Get(
     *     path="/api/v1/dashboard/stats",
     *     summary="Obter estatísticas do painel de controle",
     *     tags={"Painel de Controle"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Estatísticas do painel de controle obtidas com sucesso",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", ref="#/components/schemas/DashboardStats")
     *         )
     *     ),
     *     @OA\Response(response=401, description="Não autenticado")
     * )
     */
    public function getStatistics(Request $request): JsonResponse
    {
        $user = $request->user();

        // Users can only see their own stats unless they are approvers/admins
        $userId = $user->canApproveRequests() ? null : $user->id;

        $statistics = $this->travelRequestService->getStatistics($userId);

        return response()->json([
            'success' => true,
            'data' => $statistics,
        ]);
    }
}
