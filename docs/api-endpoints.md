# 📖 Referência de Endpoints da API

Referência completa de todos os endpoints da API disponíveis.

## URL Base
```
http://localhost:8000
```

## Autenticação
Todos os endpoints protegidos requerem um token Bearer no cabeçalho Authorization:
```
Authorization: Bearer <seu-token>
```

## Endpoints do Sistema

### Verificação de Saúde
```http
GET /api/health
```

**Nota:** Este endpoint é **público** (não requer autenticação) para permitir monitoramento de infraestrutura.

**Resposta (Status 200 - Saudável):**
```json
{
  "status": "healthy",
  "service": "Travel Manager API",
  "timestamp": "2025-09-15T19:14:57.746099Z",
  "version": "1.0.0",
  "checks": {
    "database": "healthy",
    "cache": "healthy",
    "storage": "healthy"
  }
}
```

**Resposta (Status 503 - Não Saudável):**
```json
{
  "status": "unhealthy",
  "service": "Travel Manager API",
  "timestamp": "2025-09-15T19:14:57.746099Z",
  "version": "1.0.0",
  "checks": {
    "database": "unhealthy",
    "cache": "healthy",
    "storage": "healthy"
  }
}
```

## Endpoints de Autenticação

### Registrar Usuário
```http
POST /api/v1/auth/register
```

**Corpo da Requisição:**
```json
{
  "name": "João Silva",
  "email": "joao@exemplo.com",
  "password": "senha123456",
  "role": "user"
}
```

**Resposta:**
```json
{
  "success": true,
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": 1,
      "name": "João Silva",
      "email": "joao@exemplo.com",
      "role": "user"
    },
    "token": "1|abc123...",
    "token_type": "Bearer"
  }
}
```

### Login de Usuário
```http
POST /api/v1/auth/login
```

**Corpo da Requisição:**
```json
{
  "email": "joao@exemplo.com",
  "password": "senha123"
}
```

### Obter Usuário Atual
```http
GET /api/v1/auth/me
```
**Requer:** Autenticação

### Logout
```http
POST /api/v1/auth/logout
```
**Requer:** Autenticação

### Logout de Todos os Dispositivos
```http
POST /api/v1/auth/logout-all
```
**Requer:** Autenticação

## Endpoints de Solicitações de Viagem

### Funcionalidade: Solicitar Viagem para Outro Usuário

A API suporta a criação de pedidos de viagem onde o solicitante pode ser diferente do viajante:

#### **Campos e Suas Funções:**

- **`user_id`** (automático): ID do usuário que está criando o pedido (solicitante)
- **`traveler_id`** (opcional): ID do usuário que vai viajar (viajante)
- **`requester_name`** (automático): Nome do usuário que criou o pedido
- **`traveler_name`** (automático): Nome do usuário que vai viajar

#### **Cenários de Uso:**

**Cenário 1: Solicitar viagem para si mesmo**
```json
{
  "destination": "Nova York",
  "departure_date": "2024-02-15",
  "return_date": "2024-02-20"
}
```
- `user_id` = `traveler_id` (mesmo usuário)
- `requester_name` = `traveler_name` (mesmo nome)

**Cenário 2: Solicitar viagem para outro usuário**
```json
{
  "destination": "Paris",
  "departure_date": "2024-02-25",
  "return_date": "2024-02-30",
  "traveler_id": 2
}
```
- `user_id` = 1 (João - quem solicita)
- `traveler_id` = 2 (Maria - quem viaja)
- `requester_name` = "João Silva"
- `traveler_name` = "Maria Santos" (buscado automaticamente)

#### **Exemplos Práticos:**
- **Gerente** solicita viagem para **funcionário**
- **RH** solicita viagem para **novo colaborador**
- **Assistente** solicita viagem para **executivo**

**Regras de Autorização:**
- Usuários podem ver pedidos onde são solicitante OU viajante
- Apenas o solicitante pode modificar o pedido
- Viajante e solicitante podem cancelar o pedido

**Como Funciona o traveler_id:**
- Se não informado, o viajante será o próprio solicitante
- Se informado, deve ser um ID de usuário válido existente no sistema
- O nome do viajante é buscado automaticamente do banco de dados
- Não é necessário enviar o nome do viajante separadamente

### Listar Solicitações de Viagem
```http
GET /api/v1/travel-requests
```
**Requer:** Autenticação

**Parâmetros de Query:**
- `status` - Filtrar por status (requested, approved, cancelled)
- `destination` - Filtrar por destino
- `per_page` - Número de itens por página (padrão: 15)

**Resposta:**
```json
{
  "success": true,
  "data": {
    "data": [...],
    "current_page": 1,
    "last_page": 1,
    "per_page": 15,
    "total": 0
  }
}
```

### Criar Solicitação de Viagem
```http
POST /api/v1/travel-requests
```
**Requer:** Autenticação

**Corpo da Requisição:**
```json
{
  "destination": "Nova York",
  "departure_date": "2024-02-15",
  "return_date": "2024-02-20",
  "traveler_id": 2,
  "purpose": "Reunião de negócios"
}
```

**Campos Opcionais:**
- `traveler_id` - ID do usuário que vai viajar (deve ser um ID de usuário válido existente no sistema, padrão: próprio solicitante)

**Resposta:**
```json
{
  "success": true,
  "message": "Travel request created successfully",
  "data": {
    "id": 1,
    "user_id": 1,
    "traveler_id": 2,
    "requester_name": "João Silva",
    "traveler_name": "Maria Silva",
    "destination": "Nova York",
    "departure_date": "2024-02-15",
    "return_date": "2024-02-20",
    "purpose": "Reunião de negócios",
    "status": "requested",
    "created_at": "2025-09-15T19:14:57.000000Z",
    "updated_at": "2025-09-15T19:14:57.000000Z"
  }
}
```

### Obter Solicitação de Viagem
```http
GET /api/v1/travel-requests/{id}
```
**Requer:** Autenticação

**Resposta:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "user_id": 1,
    "requester_name": "João Silva",
    "destination": "Nova York",
    "departure_date": "2024-02-15",
    "return_date": "2024-02-20",
    "purpose": "Reunião de negócios",
    "status": "requested",
    "created_at": "2025-09-15T19:14:57.000000Z",
    "updated_at": "2025-09-15T19:14:57.000000Z"
  }
}
```

### Atualizar Solicitação de Viagem
```http
PUT /api/v1/travel-requests/{id}
```
**Requer:** Autenticação

**Corpo da Requisição:**
```json
{
  "destination": "Londres",
  "departure_date": "2024-02-20",
  "return_date": "2024-02-25",
  "purpose": "Conferência internacional"
}
```

**Resposta:**
```json
{
  "success": true,
  "message": "Travel request updated successfully",
  "data": {
    "id": 1,
    "user_id": 1,
    "requester_name": "João Silva",
    "destination": "Londres",
    "departure_date": "2024-02-20",
    "return_date": "2024-02-25",
    "purpose": "Conferência internacional",
    "status": "requested",
    "created_at": "2025-09-15T19:14:57.000000Z",
    "updated_at": "2025-09-15T19:15:30.000000Z"
  }
}
```

### Deletar Solicitação de Viagem
```http
DELETE /api/v1/travel-requests/{id}
```
**Requer:** Autenticação

**Resposta:**
```json
{
  "success": true,
  "message": "Travel request deleted successfully"
}
```

### Aprovar Solicitação de Viagem
```http
PATCH /api/v1/travel-requests/{id}/approve
```
**Requer:** Autenticação + Função de aprovador

**Corpo da Requisição (opcional):**
```json
{
  "notes": "Aprovado para reunião de negócios"
}
```

### Cancelar Solicitação de Viagem
```http
PATCH /api/v1/travel-requests/{id}/cancel
```
**Requer:** Autenticação

**Regras de Cancelamento Implementadas:**

#### Para Solicitações Pendentes (requested):
- ✅ **Cancelamento sempre permitido** (sem custos)

#### Para Solicitações Aprovadas (approved):
- **Até 7 dias antes:** Cancelamento gratuito (reservas flexíveis)
- **2-7 dias antes:** Cancelamento com possível taxa (avaliação caso a caso)
- **Menos de 48h:** Apenas emergências (duty of care corporativo)

**Políticas Baseadas no Mercado Real:**
- Seguem a regra das 24h para voos (adaptada para 48h no contexto corporativo)
- Políticas flexíveis para hotéis (até 7 dias)
- Duty of care corporativo para emergências

**Autorização:**
- Solicitante (quem criou o pedido)
- Viajante (quem vai viajar)
- Aprovadores (podem cancelar qualquer pedido)

**Corpo da Requisição (opcional):**
```json
{
  "reason": "Reunião de negócios cancelada"
}
```

**Nota:** O campo `reason` é **obrigatório** para cancelamentos de emergência (menos de 48h da partida).

**Respostas de Erro Comuns:**

**400 - Cancelamento de Emergência sem Motivo:**
```json
{
  "success": false,
  "message": "Emergency cancellation requires a detailed reason. Please provide justification for this last-minute cancellation."
}
```

**400 - Cancelamento Não Permitido:**
```json
{
  "success": false,
  "message": "Emergency cancellation only: This travel request is within 48 hours of departure. Please contact your manager or HR for emergency cancellation procedures. Regular cancellations are not allowed within 48 hours to avoid last-minute costs."
}
```

**403 - Não Autorizado:**
```json
{
  "success": false,
  "message": "You are not authorized to cancel this request"
}
```

### Obter Políticas de Cancelamento
```http
GET /api/v1/travel-requests/cancellation-policies
```
**Requer:** Autenticação

**Descrição:** Retorna as regras progressivas de cancelamento implementadas no sistema, baseadas em políticas corporativas reais do mercado de viagens.

**Resposta de Sucesso (200):**
```json
{
  "success": true,
  "message": "Cancellation policies retrieved successfully",
  "data": {
    "rules": {
      "requested": {
        "can_cancel": true,
        "cost": "Gratuito",
        "description": "Cancelamento sempre permitido (sem custos)"
      },
      "approved": {
        "free_cancellation": {
          "timeframe": "Até 7 dias antes da partida",
          "cost": "Gratuito",
          "category": "FREE",
          "description": "Reservas flexíveis permitem cancelamento sem taxa"
        },
        "flexible_cancellation": {
          "timeframe": "2-7 dias antes da partida",
          "cost": "Possível taxa",
          "category": "FLEXIBLE",
          "description": "Avaliação caso a caso"
        },
        "emergency_cancellation": {
          "timeframe": "Menos de 48 horas antes da partida",
          "cost": "Apenas emergências",
          "category": "RESTRICTED",
          "description": "Duty of care corporativo - motivo obrigatório"
        }
      }
    },
    "authorization": {
      "requester": "Quem criou o pedido",
      "traveler": "Quem vai viajar",
      "approvers": "Podem cancelar qualquer pedido"
    },
    "market_basis": {
      "flight_rule": "Regra das 24h para voos (adaptada para 48h no contexto corporativo)",
      "hotel_policy": "Políticas flexíveis para hotéis (até 7 dias para cancelamento gratuito)",
      "duty_of_care": "Duty of care corporativo para emergências"
    }
  }
}
```

### Atualizar Status da Solicitação de Viagem
```http
PATCH /api/v1/travel-requests/{id}/status
```
**Requer:** Autenticação + Função de aprovador

**Corpo da Requisição:**
```json
{
  "status": "approved",
  "notes": "Notas opcionais"
}
```

## Endpoints do Dashboard

### Obter Estatísticas do Dashboard
```http
GET /api/v1/dashboard/stats
```
**Requer:** Autenticação

**Resposta:**
```json
{
  "success": true,
  "data": {
    "total_requests": 10,
    "pending_requests": 3,
    "approved_requests": 5,
    "cancelled_requests": 2
  }
}
```

## Respostas de Erro

### Erro de Validação (422)
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password field is required."]
  }
}
```

### Não Autorizado (401)
```json
{
  "message": "Unauthenticated."
}
```

### Proibido (403)
```json
{
  "message": "This action is unauthorized."
}
```

### Não Encontrado (404)
```json
{
  "success": false,
  "message": "API endpoint not found",
  "error": "The requested endpoint does not exist."
}
```

## Políticas de Cancelamento

### Visão Geral

O sistema implementa regras progressivas de cancelamento baseadas em políticas corporativas reais do mercado de viagens. Essas regras equilibram a flexibilidade necessária para negócios com controle de custos.

### Regras por Status

#### Solicitações Pendentes (requested)
- ✅ **Cancelamento sempre permitido**
- Sem custos associados
- Pode ser cancelado a qualquer momento

#### Solicitações Aprovadas (approved)

**Até 7 dias antes da partida:**
- ✅ **Cancelamento gratuito**
- Categoria: `FREE`
- Reservas flexíveis permitem cancelamento sem taxa
- Log: `Free travel cancellation`

**2-7 dias antes da partida:**
- ⚠️ **Cancelamento com possível taxa**
- Categoria: `FLEXIBLE`
- Avaliação caso a caso
- Log: `Travel cancellation with potential fees`

**Menos de 48 horas antes da partida:**
- 🚨 **Apenas emergências**
- Categoria: `RESTRICTED`
- Motivo obrigatório
- Log: `Emergency travel cancellation`
- Duty of care corporativo

### Base Teórica

**Regra das 24h para Voos:**
- Lei federal nos EUA e seguida por muitas companhias
- Adaptada para 48h no contexto corporativo
- Evita custos de última hora

**Políticas Flexíveis para Hotéis:**
- 24-48h antes do check-in sem taxa
- Até 7 dias para cancelamento gratuito
- Baseado em práticas reais do mercado

**Duty of Care Corporativo:**
- Responsabilidade legal sobre segurança dos funcionários
- Justifica cancelamentos em situações de emergência
- Documentação obrigatória para auditoria

### Logs e Auditoria

O sistema registra automaticamente:
- Categoria de cancelamento
- Antecedência da viagem
- Motivo (para emergências)
- Dados da solicitação para análise

### Exemplos de Uso

**Cancelamento Gratuito (8 dias antes):**
```json
PATCH /api/v1/travel-requests/123/cancel
{
  "reason": "Mudança de agenda"
}
```

**Cancelamento com Taxa (3 dias antes):**
```json
PATCH /api/v1/travel-requests/123/cancel
{
  "reason": "Projeto cancelado"
}
```

**Cancelamento de Emergência (12 horas antes):**
```json
PATCH /api/v1/travel-requests/123/cancel
{
  "reason": "Emergência familiar - familiar internado no hospital"
}
```

## Modelos de Dados

### Usuário
```json
{
  "id": 1,
  "name": "João Silva",
  "email": "joao@exemplo.com",
  "role": "user",
  "created_at": "2025-09-15T19:14:57.000000Z",
  "updated_at": "2025-09-15T19:14:57.000000Z"
}
```

### Solicitação de Viagem
```json
{
  "id": 1,
  "user_id": 1,
  "traveler_id": 2,
  "requester_name": "João Silva",
  "traveler_name": "Maria Silva",
  "destination": "Nova York",
  "departure_date": "2024-02-15",
  "return_date": "2024-02-20",
  "purpose": "Reunião de negócios",
  "status": "requested",
  "created_at": "2025-09-15T19:14:57.000000Z",
  "updated_at": "2025-09-15T19:14:57.000000Z"
}
```
