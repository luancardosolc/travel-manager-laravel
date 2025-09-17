# 🔍 Guia de Filtros - Travel Manager

Este documento descreve a implementação completa dos filtros por período e destino na API Travel Manager.

## 📋 Visão Geral

A funcionalidade de **filtragem por período e destino** permite aos usuários filtrar solicitações de viagem por múltiplos critérios:

- ✅ **Status** da solicitação
- ✅ **Destino** (busca parcial)
- ✅ **Período de viagem** (datas de partida e retorno)
- ✅ **Período de criação** (quando o pedido foi feito)
- ✅ **Usuário solicitante** (apenas para aprovadores)

## 🚀 Endpoint Principal

```
GET /api/v1/travel-requests
```

### Parâmetros de Filtro Disponíveis

| Parâmetro | Tipo | Descrição | Exemplo |
|-----------|------|-----------|---------|
| `status` | string | Status da solicitação | `approved`, `requested`, `cancelled` |
| `destination` | string | Destino (busca parcial) | `Nova York`, `Paris` |
| `departure_date_from` | date | Data de partida inicial | `2024-01-01` |
| `departure_date_to` | date | Data de partida final | `2024-12-31` |
| `return_date_from` | date | Data de retorno inicial | `2024-01-01` |
| `return_date_to` | date | Data de retorno final | `2024-12-31` |
| `created_date_from` | date | Data de criação inicial | `2024-01-01` |
| `created_date_to` | date | Data de criação final | `2024-12-31` |
| `user_id` | integer | ID do usuário (apenas aprovadores) | `1` |
| `per_page` | integer | Itens por página (1-100) | `15` |

## 📝 Exemplos de Uso

### 1. Filtrar por Status
```bash
curl -X GET "http://localhost:8000/api/v1/travel-requests?status=approved" \
  -H "Authorization: Bearer <seu-token>"
```

### 2. Filtrar por Destino
```bash
curl -X GET "http://localhost:8000/api/v1/travel-requests?destination=Paris" \
  -H "Authorization: Bearer <seu-token>"
```

### 3. Filtrar por Período de Viagem
```bash
curl -X GET "http://localhost:8000/api/v1/travel-requests?departure_date_from=2024-02-01&departure_date_to=2024-02-28" \
  -H "Authorization: Bearer <seu-token>"
```

### 4. Filtrar por Período de Criação
```bash
curl -X GET "http://localhost:8000/api/v1/travel-requests?created_date_from=2024-01-01&created_date_to=2024-01-31" \
  -H "Authorization: Bearer <seu-token>"
```

### 5. Combinar Múltiplos Filtros
```bash
curl -X GET "http://localhost:8000/api/v1/travel-requests?status=approved&destination=Paris&departure_date_from=2024-02-01&per_page=20" \
  -H "Authorization: Bearer <seu-token>"
```

## 🔧 Implementação Técnica

### 1. Form Request de Validação

**Arquivo**: `app/Http/Requests/FilterTravelRequestRequest.php`

```php
class FilterTravelRequestRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', Rule::in(['requested','approved','cancelled'])],
            'destination' => ['sometimes', 'string', 'max:255', 'regex:/^[a-zA-ZÀ-ÿ\s\-\'\.]+$/u'],
            'departure_date_from' => ['sometimes', 'date', 'date_format:Y-m-d', 'before_or_equal:departure_date_to'],
            'departure_date_to' => ['sometimes', 'date', 'date_format:Y-m-d', 'after_or_equal:departure_date_from'],
            // ... outros filtros
        ];
    }
}
```

### 2. Repository com Filtros

**Arquivo**: `app/Repositories/TravelRequestRepository.php`

```php
protected function applyFilters($query, array $filters): void
{
    if (isset($filters['status'])) {
        $query->where('status', $filters['status']);
    }

    if (isset($filters['destination'])) {
        $query->where('destination', 'LIKE', "%{$filters['destination']}%");
    }

    if (isset($filters['departure_date_from'])) {
        $query->where('departure_date', '>=', $filters['departure_date_from']);
    }

    if (isset($filters['departure_date_to'])) {
        $query->where('departure_date', '<=', $filters['departure_date_to']);
    }
    // ... outros filtros
}
```

### 3. Controller Atualizado

**Arquivo**: `app/Http/Controllers/Api/TravelRequestController.php`

```php
public function index(FilterTravelRequestRequest $request): JsonResponse
{
    $filters = $request->getValidatedFilters();
    $perPage = (int) ($request->validated()['per_page'] ?? 15);
    
    // Aplicar filtros baseado no tipo de usuário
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
        ]
    ]);
}
```

## 🧪 Testes Implementados

### Testes Unitários
- **FilterTravelRequestRequestSimpleTest** - Validação de parâmetros
- **TravelRequestRepositoryTest** - Lógica de filtros no repositório

### Testes de Feature
- **TravelRequestFilterFeatureTest** - Endpoints com filtros

### Executar Testes
```bash
# Testes de validação
php artisan test tests/Unit/FilterTravelRequestRequestSimpleTest.php

# Testes de feature
php artisan test tests/Feature/TravelRequestFilterFeatureTest.php

# Todos os testes
php artisan test
```

## 📊 Resposta da API

### Sucesso (200)
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "request_number": "TR-000001",
      "destination": "Paris",
      "departure_date": "2024-02-15",
      "return_date": "2024-02-20",
      "status": "approved",
      "user": {
        "id": 1,
        "name": "João Silva",
        "email": "joao@exemplo.com"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 45,
    "from": 1,
    "to": 15
  }
}
```

### Erro de Validação (422)
```json
{
  "success": false,
  "message": "The given data was invalid.",
  "errors": {
    "status": ["O status deve ser: requested, approved ou cancelled."],
    "departure_date_from": ["A data de partida inicial deve estar no formato YYYY-MM-DD."]
  }
}
```

## 🔒 Controle de Acesso

### Usuários Comuns
- Podem filtrar apenas suas próprias solicitações
- Filtros `user_id` são ignorados
- Veem solicitações onde são solicitante OU viajante

### Aprovadores/Administradores
- Podem filtrar todas as solicitações
- Podem usar filtro `user_id` para ver solicitações de usuários específicos
- Têm acesso completo a todos os filtros

## 🎯 Casos de Uso Comuns

### 1. Dashboard de Usuário
```bash
# Ver minhas solicitações aprovadas
GET /api/v1/travel-requests?status=approved

# Ver minhas viagens para Paris
GET /api/v1/travel-requests?destination=Paris

# Ver minhas viagens do próximo mês
GET /api/v1/travel-requests?departure_date_from=2024-02-01&departure_date_to=2024-02-29
```

### 2. Dashboard de Aprovador
```bash
# Ver todas as solicitações pendentes
GET /api/v1/travel-requests?status=requested

# Ver solicitações de um usuário específico
GET /api/v1/travel-requests?user_id=5

# Ver solicitações criadas esta semana
GET /api/v1/travel-requests?created_date_from=2024-01-15&created_date_to=2024-01-21
```

### 3. Relatórios
```bash
# Viagens aprovadas para Europa no primeiro trimestre
GET /api/v1/travel-requests?status=approved&destination=Europa&departure_date_from=2024-01-01&departure_date_to=2024-03-31

# Solicitações criadas em janeiro
GET /api/v1/travel-requests?created_date_from=2024-01-01&created_date_to=2024-01-31
```

## 🚨 Validações e Limitações

### Validações de Data
- Formato obrigatório: `YYYY-MM-DD`
- `departure_date_from` deve ser anterior ou igual a `departure_date_to`
- `return_date_from` deve ser anterior ou igual a `return_date_to`
- `created_date_from` deve ser anterior ou igual a `created_date_to`

### Validações de Destino
- Aceita apenas letras, espaços, hífens, apóstrofos e pontos
- Máximo 255 caracteres
- Busca parcial (case-insensitive)

### Validações de Paginação
- `per_page` deve estar entre 1 e 100
- Padrão: 15 itens por página

### Validações de Status
- Valores aceitos: `requested`, `approved`, `cancelled`
- Case-sensitive

## 🔧 Troubleshooting

### Problema: Filtros não funcionam
**Solução**: Verificar se o usuário tem permissão para ver as solicitações

### Problema: Erro 422 em datas
**Solução**: Verificar formato da data (deve ser YYYY-MM-DD)

### Problema: Filtro de destino não encontra resultados
**Solução**: Verificar se o destino contém apenas caracteres permitidos

### Problema: Filtro user_id não funciona
**Solução**: Verificar se o usuário é aprovador/administrador

## 📈 Performance

### Otimizações Implementadas
- Índices no banco de dados para campos de filtro
- Eager loading de relacionamentos
- Cache de consultas frequentes
- Paginação para grandes volumes de dados

### Recomendações
- Use filtros específicos para reduzir resultados
- Limite `per_page` para consultas grandes
- Combine filtros para consultas mais precisas

## 🔄 Histórico de Versões

- **v1.0.0** - Implementação inicial dos filtros básicos
- **v1.1.0** - Adição de filtros de data de criação
- **v1.2.0** - Melhorias na validação e mensagens de erro
- **v1.3.0** - Implementação completa de testes
- **v1.4.0** - Documentação OpenAPI completa
