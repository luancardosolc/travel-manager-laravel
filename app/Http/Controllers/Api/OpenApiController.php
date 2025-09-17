<?php

namespace App\Http\Controllers\Api;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Travel Manager API",
 *     version="1.1.0",
 *     description="API completa para gerenciamento de solicitações de viagem corporativa com regras progressivas de cancelamento baseadas em políticas reais do mercado. Inclui autenticação JWT, controle de permissões, dashboard estatístico e sistema de notificações.",
 *     @OA\Contact(
 *         email="admin@travelmanager.com",
 *         name="Travel Manager Support"
 *     ),
 *     @OA\License(
 *         name="MIT",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 *
 * @OA\Server(
 *     url="http://localhost:8000",
 *     description="Servidor de Desenvolvimento Local"
 * )
 * @OA\Server(
 *     url="https://api.travelmanager.com",
 *     description="Servidor de Produção"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Token de autenticação Bearer (Laravel Sanctum). Inclua o token no header Authorization no formato: 'Bearer {token}'"
 * )
 *
 * @OA\Tag(
 *     name="Solicitações de Viagem",
 *     description="Endpoints para gerenciamento de solicitações de viagem corporativa"
 * )
 *
 * @OA\Tag(
 *     name="Autenticação",
 *     description="Endpoints para autenticação e gerenciamento de usuários"
 * )
 *
 * @OA\Tag(
 *     name="Sistema",
 *     description="Endpoints do sistema e monitoramento"
 * )
 *
 * @OA\Tag(
 *     name="Painel de Controle",
 *     description="Endpoints para dashboard e estatísticas"
 * )
 *
 * @OA\Tag(
 *     name="Gerenciamento de Usuários",
 *     description="Endpoints para administração de usuários e permissões"
 * )
 *
 * @OA\Schema(
 *     schema="TravelRequest",
 *     type="object",
 *     title="Solicitação de Viagem",
 *     description="Modelo de dados para solicitação de viagem corporativa com regras progressivas de cancelamento",
 *     @OA\Property(property="id", type="integer", example=1, description="ID único da solicitação"),
 *     @OA\Property(property="user_id", type="integer", example=1, description="ID do usuário que criou a solicitação"),
 *     @OA\Property(property="traveler_id", type="integer", example=2, description="ID do usuário que viajará"),
 *     @OA\Property(property="request_number", type="string", example="TR-2024-0001", description="Número único da solicitação"),
 *     @OA\Property(property="requester_name", type="string", example="João Silva", description="Nome do solicitante"),
 *     @OA\Property(property="traveler_name", type="string", example="Maria Silva", description="Nome do viajante"),
 *     @OA\Property(property="destination", type="string", example="Nova York", description="Destino da viagem"),
 *     @OA\Property(property="departure_date", type="string", format="date", example="2024-02-15", description="Data de partida"),
 *     @OA\Property(property="return_date", type="string", format="date", example="2024-02-20", description="Data de retorno"),
 *     @OA\Property(property="purpose", type="string", example="Reunião de negócios", description="Propósito da viagem"),
 *     @OA\Property(property="status", type="string", enum={"requested", "approved", "cancelled"}, example="requested", description="Status atual da solicitação"),
 *     @OA\Property(property="estimated_cost", type="number", format="float", example=1500.00, description="Custo estimado da viagem"),
 *     @OA\Property(property="accommodation_preference", type="string", example="Hotel 4 estrelas", description="Preferência de hospedagem"),
 *     @OA\Property(property="transport_preference", type="string", example="Voo direto", description="Preferência de transporte"),
 *     @OA\Property(property="approved_by", type="integer", nullable=true, example=3, description="ID do usuário que aprovou"),
 *     @OA\Property(property="approved_at", type="string", format="date-time", nullable=true, description="Data e hora da aprovação"),
 *     @OA\Property(property="approval_notes", type="string", nullable=true, example="Aprovado para reunião de negócios", description="Notas da aprovação"),
 *     @OA\Property(property="cancellation_reason", type="string", nullable=true, example="Reunião cancelada", description="Motivo do cancelamento"),
 *     @OA\Property(property="cancelled_at", type="string", format="date-time", nullable=true, description="Data e hora do cancelamento"),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Data de criação"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Data da última atualização")
 * )
 *
 * @OA\Schema(
 *     schema="CancellationPolicy",
 *     type="object",
 *     title="Política de Cancelamento",
 *     description="Regras progressivas de cancelamento baseadas em políticas corporativas",
 *     @OA\Property(
 *         property="rules",
 *         type="object",
 *         description="Regras de cancelamento por status",
 *         @OA\Property(
 *             property="requested",
 *             type="object",
 *             description="Solicitações pendentes",
 *             @OA\Property(property="can_cancel", type="boolean", example=true),
 *             @OA\Property(property="cost", type="string", example="Gratuito"),
 *             @OA\Property(property="description", type="string", example="Cancelamento sempre permitido (sem custos)")
 *         ),
 *         @OA\Property(
 *             property="approved",
 *             type="object",
 *             description="Solicitações aprovadas",
 *             @OA\Property(
 *                 property="free_cancellation",
 *                 type="object",
 *                 description="Até 7 dias antes da partida",
 *                 @OA\Property(property="timeframe", type="string", example="Até 7 dias antes"),
 *                 @OA\Property(property="cost", type="string", example="Gratuito"),
 *                 @OA\Property(property="category", type="string", example="FREE"),
 *                 @OA\Property(property="description", type="string", example="Reservas flexíveis permitem cancelamento sem taxa")
 *             ),
 *             @OA\Property(
 *                 property="flexible_cancellation",
 *                 type="object",
 *                 description="2-7 dias antes da partida",
 *                 @OA\Property(property="timeframe", type="string", example="2-7 dias antes"),
 *                 @OA\Property(property="cost", type="string", example="Possível taxa"),
 *                 @OA\Property(property="category", type="string", example="FLEXIBLE"),
 *                 @OA\Property(property="description", type="string", example="Avaliação caso a caso")
 *             ),
 *             @OA\Property(
 *                 property="emergency_cancellation",
 *                 type="object",
 *                 description="Menos de 48 horas antes da partida",
 *                 @OA\Property(property="timeframe", type="string", example="Menos de 48h"),
 *                 @OA\Property(property="cost", type="string", example="Apenas emergências"),
 *                 @OA\Property(property="category", type="string", example="RESTRICTED"),
 *                 @OA\Property(property="description", type="string", example="Duty of care corporativo - motivo obrigatório")
 *             )
 *         )
 *     ),
 *     @OA\Property(
 *         property="authorization",
 *         type="object",
 *         description="Quem pode cancelar",
 *         @OA\Property(property="requester", type="string", example="Quem criou o pedido"),
 *         @OA\Property(property="traveler", type="string", example="Quem vai viajar"),
 *         @OA\Property(property="approvers", type="string", example="Podem cancelar qualquer pedido")
 *     ),
 *     @OA\Property(
 *         property="market_basis",
 *         type="object",
 *         description="Base teórica das regras",
 *         @OA\Property(property="flight_rule", type="string", example="Regra das 24h para voos (adaptada para 48h no contexto corporativo)"),
 *         @OA\Property(property="hotel_policy", type="string", example="Políticas flexíveis para hotéis (até 7 dias para cancelamento gratuito)"),
 *         @OA\Property(property="duty_of_care", type="string", example="Duty of care corporativo para emergências")
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     type="object",
 *     title="Resposta de Erro",
 *     @OA\Property(property="success", type="boolean", example=false),
 *     @OA\Property(property="message", type="string", example="Mensagem de erro"),
 *     @OA\Property(property="errors", type="object", nullable=true, description="Detalhes dos erros de validação")
 * )
 *
 * @OA\Schema(
 *     schema="SuccessResponse",
 *     type="object",
 *     title="Resposta de Sucesso",
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(property="message", type="string", example="Operação realizada com sucesso"),
 *     @OA\Property(property="data", type="object", description="Dados retornados")
 * )
 *
 * @OA\Schema(
 *     schema="User",
 *     type="object",
 *     title="Usuário",
 *     description="Modelo de dados do usuário",
 *     @OA\Property(property="id", type="integer", example=1, description="ID único do usuário"),
 *     @OA\Property(property="name", type="string", example="João Silva", description="Nome completo"),
 *     @OA\Property(property="email", type="string", format="email", example="joao@exemplo.com", description="Email do usuário"),
 *     @OA\Property(property="role", type="string", enum={"user", "approver", "admin"}, example="user", description="Função do usuário"),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Data de criação"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Data da última atualização")
 * )
 *
 * @OA\Schema(
 *     schema="DashboardStats",
 *     type="object",
 *     title="Estatísticas do Dashboard",
 *     description="Estatísticas para o painel de controle",
 *     @OA\Property(property="total_requests", type="integer", example=10, description="Total de solicitações"),
 *     @OA\Property(property="pending_requests", type="integer", example=3, description="Solicitações pendentes"),
 *     @OA\Property(property="approved_requests", type="integer", example=5, description="Solicitações aprovadas"),
 *     @OA\Property(property="cancelled_requests", type="integer", example=2, description="Solicitações canceladas")
 * )
 */
class OpenApiController
{
    // Este controller serve apenas para documentação OpenAPI
    // Não contém métodos, apenas anotações para o Swagger
}
