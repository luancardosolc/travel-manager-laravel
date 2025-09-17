# 🧪 Guia de Testes

Aprenda como testar os endpoints da API Travel Manager.

## Usando Swagger UI (Recomendado)

### 1. Acessar Swagger UI
Abra seu navegador e navegue para:
```
http://localhost:8000/api/documentation
```

### 2. Registrar e Autorizar
1. Vá para `POST /api/v1/auth/register`
2. Crie uma conta de usuário
3. Copie o token da resposta
4. Clique em "Authorize" e digite: `Bearer <seu-token>`

### 3. Testar Endpoints
Agora você pode testar qualquer endpoint interativamente no Swagger UI.

## Usando cURL

### Verificação de Saúde
```bash
curl http://localhost:8000/api/health
```

### Registrar um Usuário
```bash
curl -X POST http://localhost:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Usuário Teste",
    "email": "teste@exemplo.com",
    "password": "senha123456",
    "role": "user"
  }'
```

### Login
```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "teste@exemplo.com",
    "password": "senha123"
  }'
```

### Obter Informações do Usuário
```bash
curl -X GET http://localhost:8000/api/v1/auth/me \
  -H "Authorization: Bearer <seu-token>"
```

### Criar uma Solicitação de Viagem
```bash
curl -X POST http://localhost:8000/api/v1/travel-requests \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <seu-token>" \
  -d '{
    "destination": "Nova York",
    "departure_date": "2024-02-15",
    "return_date": "2024-02-20",
    "purpose": "Reunião de negócios"
  }'
```

### Listar Solicitações de Viagem
```bash
curl -X GET http://localhost:8000/api/v1/travel-requests \
  -H "Authorization: Bearer <seu-token>"
```

### Obter Estatísticas do Dashboard
```bash
curl -X GET http://localhost:8000/api/v1/dashboard/stats \
  -H "Authorization: Bearer <seu-token>"
```

## Cenários de Teste

### Cenário 1: Fluxo Completo do Usuário
1. **Registrar um usuário**
2. **Obter informações do usuário** para verificar a conta
3. **Criar uma solicitação de viagem**
4. **Listar solicitações de viagem** para ver sua solicitação
5. **Obter estatísticas do dashboard** para ver estatísticas

### Cenário 2: Fluxo do Aprovador
1. **Registrar um usuário aprovador** (função: "approver")
2. **Criar uma solicitação de viagem** como usuário regular
3. **Fazer login como aprovador**
4. **Listar todas as solicitações de viagem** (aprovadores podem ver todas)
5. **Aprovar a solicitação de viagem**

### Cenário 3: Tratamento de Erros
1. **Tentar acessar endpoint protegido sem token** (deve retornar 401)
2. **Tentar criar solicitação de viagem com dados inválidos** (deve retornar 422)
3. **Tentar acessar endpoint inexistente** (deve retornar 404)

## Exemplos de Dados de Teste

### Solicitação de Viagem Válida
```json
{
  "destination": "São Francisco",
  "departure_date": "2024-03-01",
  "return_date": "2024-03-05",
  "purpose": "Reunião com cliente e demonstração de produto"
}
```

### Solicitação de Viagem Inválida (Campos Ausentes)
```json
{
  "destination": "São Francisco"
}
```

### Usuário com Função de Aprovador
```json
{
  "name": "Usuário Gerente",
  "email": "gerente@exemplo.com",
  "password": "senha123456",
  "role": "approver"
}
```

## Testes Automatizados com PHPUnit

### Comandos Básicos

```bash
# Executar TODOS os testes
php artisan test

# Executar apenas testes unitários
php artisan test --testsuite=Unit

# Executar apenas testes de feature
php artisan test --testsuite=Feature

# Executar um arquivo específico
php artisan test tests/Unit/FilterTravelRequestRequestSimpleTest.php

# Executar um método específico
php artisan test --filter=it_validates_status_parameter
```

### Comandos Avançados

```bash
# Saída compacta (menos verboso)
php artisan test --compact

# Execução paralela (mais rápido)
php artisan test --parallel

# Com cobertura de código
php artisan test --coverage

# Mostrar os 10 testes mais lentos
php artisan test --profile

# Executar sem configuração de banco
php artisan test --without-databases

# Recriar bancos de dados de teste
php artisan test --recreate-databases
```

### Testes Disponíveis

#### ✅ Testes Unitários (Funcionando)
- **FilterTravelRequestRequestSimpleTest** - Validação de filtros
  - Validação de status (requested, approved, cancelled)
  - Validação de destino (regex, caracteres especiais)
  - Validação de formatos de data (YYYY-MM-DD)
  - Validação de per_page (1-100)
  - Mensagens de erro customizadas
  - Parâmetros opcionais

#### ✅ Testes de Feature (Funcionando)
- **TravelRequestFilterFeatureTest** - Endpoints com filtros
  - Validação de parâmetros inválidos
  - Aceitação de parâmetros válidos
  - Autenticação obrigatória
  - Tratamento de parâmetros vazios

#### ⚠️ Testes com Dependências de Banco
- **TravelRequestRepositoryTest** - Lógica de filtros no repositório
- **FilterTravelRequestRequestTest** - Validação completa de filtros

### Configuração de Banco para Testes

#### Opção 1: MySQL (Recomendado)
```bash
# Criar banco de teste
mysql -u root -p -e "CREATE DATABASE travel_manager_test;"

# Executar migrações
php artisan migrate --env=testing

# Executar testes
php artisan test
```

#### Opção 2: SQLite (Mais Simples)
```bash
# Instalar SQLite
sudo apt-get install php-sqlite3

# Configurar phpunit.xml para usar SQLite
# DB_CONNECTION=sqlite
# DB_DATABASE=:memory:
```

### Exemplo de Saída dos Testes

```
PASS  Tests\Unit\FilterTravelRequestRequestSimpleTest
✓ it validates status parameter                   0.10s  
✓ it validates destination parameter              0.01s  
✓ it validates date parameters                    0.01s  
✓ it validates per page parameter                 0.01s  
✓ it returns custom error messages                0.01s  
✓ it allows optional parameters                   0.01s  

Tests:    6 passed (29 assertions)
Duration: 0.18s
```

### Estrutura dos Testes

#### Teste Unitário
```php
<?php
namespace Tests\Unit;

use Tests\TestCase;

class MeuTeste extends TestCase
{
    /** @test */
    public function it_does_something()
    {
        // Arrange: Preparar dados
        // Act: Executar ação  
        // Assert: Verificar resultado
        $this->assertTrue(true);
    }
}
```

#### Teste de Feature
```php
<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class MeuTesteFeature extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_tests_api_endpoint()
    {
        $response = $this->getJson('/api/endpoint');
        $response->assertStatus(200);
    }
}
```

### Comandos Recomendados para Desenvolvimento

```bash
# Para desenvolvimento diário (testes rápidos)
php artisan test tests/Unit/FilterTravelRequestRequestSimpleTest.php

# Para verificar tudo que funciona
php artisan test --testsuite=Unit --compact

# Para ver cobertura de código
php artisan test --coverage

# Para executar em paralelo (mais rápido)
php artisan test --parallel

# Para debug de testes específicos
php artisan test --filter=it_validates_status_parameter -v
```

### Troubleshooting de Testes

#### Problema: "could not find driver (Connection: sqlite)"
**Solução**: Instalar SQLite ou configurar MySQL
```bash
sudo apt-get install php-sqlite3
# OU configurar MySQL para testes
```

#### Problema: "Database does not exist"
**Solução**: Criar banco de teste
```bash
mysql -u root -p -e "CREATE DATABASE travel_manager_test;"
```

#### Problema: Warnings sobre `@test`
**Explicação**: São apenas avisos sobre PHPUnit 12, não afetam os testes

#### Problema: Testes lentos
**Solução**: Usar execução paralela
```bash
php artisan test --parallel
```

### Executar Testes no Docker

```bash
# Executar todos os testes
docker-compose exec app php artisan test

# Executar suite específica
docker-compose exec app php artisan test --testsuite=Unit

# Executar com cobertura
docker-compose exec app php artisan test --coverage
```

## Testes de Email e Filas

### Teste de Email via Queue
A aplicação inclui um sistema completo de teste para verificar se o envio de email através do container de fila está funcionando corretamente.

#### Pré-requisitos
1. **Container de fila rodando**: `travel-manager-queue`
2. **Redis configurado**: Para processamento de filas
3. **Mailtrap configurado**: Para receber emails de teste

#### Configuração do Mailtrap
1. Criar conta em https://mailtrap.io
2. Criar um novo inbox
3. Atualizar `.env` com suas credenciais:
   ```env
   MAIL_MAILER=smtp
   MAIL_HOST=sandbox.smtp.mailtrap.io
   MAIL_PORT=2525
   MAIL_USERNAME=seu_username_do_mailtrap
   MAIL_PASSWORD=sua_senha_do_mailtrap
   MAIL_ENCRYPTION=tls
   MAIL_FROM_ADDRESS="teste@travel-manager.com"
   MAIL_FROM_NAME="Travel Manager Test"
   
   # Configurar queue para Redis
   QUEUE_CONNECTION=redis
   REDIS_HOST=redis
   REDIS_PASSWORD=redis_password
   ```

#### Executar Teste de Email
```bash
# Executar teste de email via queue usando comando Artisan
docker exec travel-manager-app php artisan test:email-queue seu-email@exemplo.com

# Monitorar processamento
docker logs travel-manager-queue --tail 20

# Processar jobs manualmente
docker exec travel-manager-queue php artisan queue:work --once

# Monitorar status da fila
docker exec travel-manager-app php artisan queue:monitor default
```

#### O que o teste verifica
1. **Container de fila funcionando**: Se o `travel-manager-queue` está ativo
2. **Processamento de jobs**: Se a aplicação consegue processar jobs da fila
3. **Envio de email**: Se o sistema de email está configurado corretamente
4. **Integração Mailtrap**: Se os emails chegam na caixa de entrada do Mailtrap

#### Arquivos criados para o teste
- `app/Jobs/TestEmailJob.php` - Job para envio de email
- `app/Mail/TestEmail.php` - Mailable para o email de teste
- `resources/views/emails/test.blade.php` - Template do email
- `app/Console/Commands/TestEmailQueueCommand.php` - Comando Artisan para testes

#### Como funciona o sistema de filas
1. **Job Dispatch**: O comando `test:email-queue` cria e despacha um `TestEmailJob`
2. **Queue Processing**: O container `travel-manager-queue` processa jobs automaticamente
3. **Email Sending**: O job executa o envio do email via SMTP
4. **Logging**: Todo o processo é logado para monitoramento

#### Comandos úteis para monitoramento
```bash
# Ver logs do container de fila
docker logs travel-manager-queue --tail 20

# Ver logs da aplicação
docker logs travel-manager-app --tail 20

# Verificar status da fila
docker exec travel-manager-app php artisan queue:monitor default

# Processar jobs manualmente (se necessário)
docker exec travel-manager-queue php artisan queue:work --once --verbose

# Ver jobs falhados
docker exec travel-manager-app php artisan queue:failed
```

## Ferramentas de Teste de API

### Coleção Postman
Você pode importar a documentação Swagger para o Postman:
1. Exporte a especificação OpenAPI do Swagger UI
2. Importe no Postman
3. Configure variáveis de ambiente para URL base e tokens

### Insomnia
Similar ao Postman, você pode importar a especificação OpenAPI.

### HTTPie
```bash
# Instalar HTTPie
pip install httpie

# Testar endpoints
http GET localhost:8000/api/health
http POST localhost:8000/api/v1/auth/register name="Usuário Teste" email="teste@exemplo.com" password="senha123456" role="user"
```

## Testes de Performance

### Teste de Carga com Apache Bench
```bash
# Testar endpoint de saúde
ab -n 1000 -c 10 http://localhost:8000/api/health

# Testar endpoint autenticado (substitua pelo seu token)
ab -n 100 -c 5 -H "Authorization: Bearer <seu-token>" http://localhost:8000/api/v1/travel-requests
```

## Dicas de Debug

### Verificar Cabeçalhos de Resposta
```bash
curl -I http://localhost:8000/api/health
```

### Saída Verbosa do cURL
```bash
curl -v -X POST http://localhost:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Teste","email":"teste@exemplo.com","password":"senha123456","role":"user"}'
```

### Verificar Logs do Laravel
```bash
docker-compose exec app tail -f /var/www/html/storage/logs/laravel.log
```

### Verificar Banco de Dados
```bash
# Conectar ao MySQL
docker-compose exec db mysql -u travel_user -p travel_manager

# Verificar tabela users
SELECT * FROM users;

# Verificar tabela travel_requests
SELECT * FROM travel_requests;
```
