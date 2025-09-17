# 🏗️ Arquitetura

Detalhes técnicos e estrutura do projeto da API Travel Manager.

## Stack Tecnológico

### Backend
- **Laravel 12.x** - Framework web PHP
- **PHP 8.2** - Linguagem de programação
- **Laravel Sanctum** - Autenticação de API
- **MySQL 8.0** - Banco de dados principal
- **Redis 7** - Cache e armazenamento de filas
- **Laravel Queue** - Sistema de filas assíncronas

### Infraestrutura
- **Docker** - Containerização
- **Docker Compose** - Orquestração multi-container
- **Nginx** - Servidor web e proxy reverso
- **PHP-FPM** - Gerenciador de processos PHP
- **Supervisor** - Gerenciamento de processos
- **Queue Workers** - Processamento assíncrono de jobs

### Ferramentas de Desenvolvimento
- **Swagger/OpenAPI 3.0** - Documentação da API
- **L5-Swagger** - Integração Laravel Swagger
- **Composer** - Gerenciamento de dependências PHP

## Arquitetura do Sistema

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Navegador     │    │   Cliente API   │    │   App Mobile    │
└─────────┬───────┘    └─────────┬───────┘    └─────────┬───────┘
          │                      │                      │
          └──────────────────────┼──────────────────────┘
                                 │
                    ┌─────────────▼─────────────┐
                    │        Nginx              │
                    │    (Porta 8000)           │
                    └─────────────┬─────────────┘
                                  │
                    ┌─────────────▼─────────────┐
                    │      App Laravel          │
                    │    (PHP 8.2 + FPM)        │
                    └─────────────┬─────────────┘
                                  │
                    ┌─────────────▼─────────────┐
                    │        MySQL 8.0          │
                    │      (Porta 3306)         │
                    └───────────────────────────┘
                                  │
                    ┌─────────────▼─────────────┐
                    │        Redis 7            │
                    │      (Porta 6379)         │
                    └───────────────────────────┘
                                  │
                    ┌─────────────▼─────────────┐
                    │     Queue Workers         │
                    │   (Processamento Jobs)    │
                    └───────────────────────────┘
```

## Estrutura do Projeto

```
travel-manager-laravel/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/
│   │   │       ├── AuthController.php
│   │   │       └── TravelRequestController.php
│   │   ├── Requests/
│   │   │   ├── LoginRequest.php
│   │   │   ├── RegisterRequest.php
│   │   │   ├── StoreTravelRequestRequest.php
│   │   │   └── UpdateTravelRequestRequest.php
│   │   └── Resources/
│   │       ├── TravelRequestResource.php
│   │       └── TravelRequestCollection.php
│   ├── Models/
│   │   ├── User.php
│   │   └── TravelRequest.php
│   ├── Services/
│   │   └── TravelRequestService.php
│   └── DTOs/
│       └── TravelRequestDTO.php
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 2025_09_15_141611_create_travel_requests_table.php
│   │   └── ...
│   └── seeders/
├── docker/
│   ├── nginx/
│   │   └── conf.d/
│   │       └── default.conf
│   ├── php/
│   │   └── local.ini
│   └── supervisor/
│       └── supervisord.conf
├── routes/
│   ├── api.php
│   └── web.php
├── storage/
│   └── api-docs.json
├── docs/
│   ├── quick-start.md
│   ├── authentication.md
│   ├── api-endpoints.md
│   ├── testing.md
│   ├── troubleshooting.md
│   └── architecture.md
├── docker-compose.yml
├── Dockerfile
└── README.md
```

## Schema do Banco de Dados

### Tabela Users
```sql
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'approver') DEFAULT 'user',
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);
```

### Tabela Travel Requests
```sql
CREATE TABLE travel_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    requester_name VARCHAR(255) NOT NULL,
    destination VARCHAR(255) NOT NULL,
    departure_date DATE NOT NULL,
    return_date DATE NOT NULL,
    purpose TEXT NULL,
    status ENUM('requested', 'approved', 'cancelled') DEFAULT 'requested',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Tabela Personal Access Tokens
```sql
CREATE TABLE personal_access_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tokenable_type VARCHAR(255) NOT NULL,
    tokenable_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    abilities TEXT NULL,
    last_used_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    INDEX (tokenable_type, tokenable_id)
);
```

## Arquitetura da API

### Fluxo de Requisição
1. **Cliente** envia requisição HTTP para Nginx
2. **Nginx** encaminha requisição para PHP-FPM
3. **Laravel** processa requisição através da pilha de middleware
4. **Controller** gerencia lógica de negócio
5. **Service** gerencia operações complexas
6. **Model** interage com banco de dados
7. **Resposta** é retornada pelo mesmo caminho

### Fluxo de Autenticação
1. **Usuário** registra/faz login via `/api/v1/auth/register` ou `/api/v1/auth/login`
2. **Laravel Sanctum** gera um token
3. **Token** é retornado ao cliente
4. **Cliente** inclui token no cabeçalho `Authorization: Bearer <token>`
5. **Laravel Sanctum** valida token em rotas protegidas
6. **Usuário** é autenticado para a requisição

### Fluxo de Autorização
1. **Usuário** faz requisição para endpoint protegido
2. **Laravel Sanctum** autentica o usuário
3. **Policy/Gate** verifica permissões do usuário
4. **Requisição** é permitida ou negada baseada na função do usuário

## Padrões de Design

### Padrão Repository
- **TravelRequestService** atua como camada de serviço
- Encapsula lógica de negócio
- Fornece interface limpa para controllers

### Padrão DTO
- **TravelRequestDTO** para transferência de dados
- Manipulação de dados type-safe
- Validação na fronteira

### Padrão Resource
- **TravelRequestResource** para respostas da API
- Formato de resposta consistente
- Transformação e serialização de dados

### Validação de Requisição
- Classes **Form Request** para validação de entrada
- Regras de validação centralizadas
- Mensagens de erro customizadas

## Recursos de Segurança

### Autenticação
- **Laravel Sanctum** para autenticação de token de API
- Autenticação **baseada em token** (stateless)
- Geração **automática de token** no registro/login

### Autorização
- **Controle de acesso baseado em funções** (RBAC)
- Autorização **baseada em políticas**
- **Middleware** para proteção de rotas

### Proteção de Dados
- **Validação e sanitização** de entrada
- Proteção contra **SQL injection** via Eloquent ORM
- Proteção contra **XSS** via Blade templating
- Proteção **CSRF** para rotas web

### Cabeçalhos de Segurança
- Configuração **CORS**
- **Cabeçalhos de segurança** no Nginx
- **Rate limiting** (configurável)

## Considerações de Performance

### Cache
- **Redis** para cache da aplicação
- Cache de **resultados de consulta**
- Cache de **compilação de views**

### Sistema de Filas
- **Redis** como driver de filas
- **Queue Workers** dedicados para processamento assíncrono
- **Jobs** para operações que não precisam de resposta imediata
- **TestEmailJob** para envio de emails assíncronos
- **Logs estruturados** para monitoramento de jobs
- **Processamento automático** via container `travel-manager-queue`
- **Retry automático** para jobs falhados (3 tentativas)
- **Timeout configurável** para jobs longos (90 segundos)

### Otimização de Banco de Dados
- **Colunas indexadas** para campos consultados frequentemente
- **Eager loading** para prevenir consultas N+1
- **Paginação** para grandes conjuntos de dados

### Otimização de Container
- Builds Docker **multi-stage**
- Configuração **otimizada** do PHP-FPM
- Compressão **gzip** do Nginx

## Monitoramento e Logging

### Logs da Aplicação
- Logging **estruturado** do Laravel
- Logging de **requisição/resposta**
- **Rastreamento de erros** e relatórios

### Verificações de Saúde
- Endpoint de **saúde** (`/api/health`) - **público** (sem autenticação)
- Monitoramento de **conexão com banco de dados**
- Verificações de **disponibilidade de serviço**
- **Status codes** apropriados (200 para saudável, 503 para não saudável)

### Métricas
- Endpoint de **métricas básicas** (`/api/metrics`)
- Monitoramento de **performance**
- Rastreamento de **uso de recursos**

## Arquitetura de Deploy

### Ambiente de Desenvolvimento
- **Docker Compose** para desenvolvimento local
- **Hot reloading** para mudanças de código
- **Modo debug** habilitado

### Considerações de Produção
- **Variáveis de ambiente** para configuração
- Terminação **SSL/TLS**
- Capacidades de **load balancing**
- **Replicação** de banco de dados
- Estratégias de **backup**
- **Monitoramento** e alertas

## Sistema de Filas

### Arquitetura de Filas
O sistema de filas é baseado em Redis e processa jobs de forma assíncrona:

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│   Aplicação     │    │      Redis      │    │  Queue Worker   │
│   (Laravel)     │    │   (Fila Jobs)   │    │   (Container)   │
└─────────┬───────┘    └─────────┬───────┘    └─────────┬───────┘
          │                      │                      │
          │ 1. Dispatch Job      │                      │
          ├─────────────────────►│                      │
          │                      │                      │
          │                      │ 2. Job na Fila       │
          │                      ├─────────────────────►│
          │                      │                      │
          │                      │                      │ 3. Processa Job
          │                      │                      │    (Email, etc)
          │                      │                      │
          │                      │ 4. Job Concluído     │
          │                      ◄─────────────────────┤
          │                      │                      │
```

### Componentes do Sistema de Filas

#### 1. Queue Driver (Redis)
- **Configuração**: `QUEUE_CONNECTION=redis`
- **Host**: `REDIS_HOST=redis`
- **Senha**: `REDIS_PASSWORD=redis_password`
- **Porta**: 6379

#### 2. Queue Worker Container
- **Container**: `travel-manager-queue`
- **Comando**: `php artisan queue:work --verbose --tries=3 --timeout=90`
- **Processamento**: Contínuo e automático
- **Restart**: `unless-stopped`

#### 3. Jobs Disponíveis
- **TestEmailJob**: Envio de emails de teste
- **Timeout**: 60 segundos
- **Tentativas**: 3 retries automáticos
- **Logging**: Estruturado com contexto

#### 4. Monitoramento
- **Status da fila**: `php artisan queue:monitor default`
- **Jobs falhados**: `php artisan queue:failed`
- **Logs**: `docker logs travel-manager-queue`
- **Processamento manual**: `php artisan queue:work --once`

### Fluxo de Processamento de Jobs

1. **Dispatch**: Aplicação cria e despacha job para Redis
2. **Queue**: Job fica na fila Redis aguardando processamento
3. **Worker**: Container `travel-manager-queue` pega job da fila
4. **Processamento**: Job é executado (envio de email, etc.)
5. **Logging**: Resultado é logado (sucesso ou falha)
6. **Cleanup**: Job é removido da fila após conclusão

### Configuração de Produção

#### Variáveis de Ambiente
```env
QUEUE_CONNECTION=redis
REDIS_HOST=redis
REDIS_PASSWORD=redis_password
REDIS_PORT=6379
```

#### Docker Compose
```yaml
queue:
  build:
    context: .
    dockerfile: Dockerfile
  container_name: travel-manager-queue
  restart: unless-stopped
  command: php artisan queue:work --verbose --tries=3 --timeout=90
  environment:
    REDIS_HOST: redis
  volumes:
    - ./:/var/www/html
  depends_on:
    - db
    - redis
  networks:
    - travel-manager-network
```

## Escalabilidade

### Escalabilidade Horizontal
- Design de aplicação **stateless**
- Pronto para **load balancer**
- Suporte a **réplicas de leitura** do banco de dados

### Escalabilidade Vertical
- **Alocação de recursos** em containers
- **Otimização** de banco de dados
- Estratégias de **cache**

### Pronto para Microsserviços
- Design **API-first**
- **Fronteiras de serviço** claramente definidas
- Capacidade de **deploy independente**
