# 🔐 Configuração CSRF - Travel Manager

Guia completo sobre a configuração CSRF para APIs e Swagger UI.

## 📋 Visão Geral

O Laravel Sanctum aplica validação CSRF para requisições stateful, mas APIs e documentação Swagger precisam de exceções para funcionar corretamente. Esta documentação explica como o sistema está configurado para resolver o erro "CSRF token mismatch".

## 🎯 Problema Resolvido

### Erro Original
```
{
    "message": "CSRF token mismatch.",
    "exception": "Symfony\\Component\\HttpKernel\\Exception\\HttpException"
}
```

### Causa
- Laravel Sanctum aplica validação CSRF para requisições stateful
- Swagger UI não envia token CSRF correto
- Rotas de API não estavam configuradas como exceções

## 🔧 Solução Implementada

### 1. Middleware CSRF Personalizado

**Arquivo:** `app/Http/Middleware/VerifyCsrfToken.php`

```php
<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    protected $except = [
        // API routes - exclude from CSRF verification
        'api/*',
        
        // Swagger/OpenAPI documentation routes
        'api/documentation*',
        
        // Health check endpoints
        'health',
        'up',
        
        // Webhook endpoints (if any)
        'webhooks/*',
    ];
}
```

### 2. Configuração do Bootstrap

**Arquivo:** `bootstrap/app.php`

```php
->withMiddleware(function (Middleware $middleware): void {
    // Configure API middleware
    $middleware->api(prepend: [
        \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
    ]);
    
    // Configure web middleware to use our custom CSRF middleware
    $middleware->web(append: [
        \App\Http\Middleware\VerifyCsrfToken::class,
    ]);
    
    // Configure Sanctum middleware to use our custom CSRF middleware
    $middleware->alias([
        'csrf' => \App\Http\Middleware\VerifyCsrfToken::class,
    ]);
})
```

### 3. Configuração do Sanctum

**Arquivo:** `config/sanctum.php`

```php
'middleware' => [
    'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
    'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
    'validate_csrf_token' => App\Http\Middleware\VerifyCsrfToken::class,
],
```

## 🧪 Testando a Configuração

### Comando de Teste
```bash
# Testar configuração CSRF
docker-compose exec app php artisan csrf:test
```

**Saída esperada:**
```
🔍 Testing CSRF Configuration...
📋 CSRF Exempt Routes:
   - api/*
   - api/documentation*
   - health
   - up
   - webhooks/*
🧪 Testing route exemptions:
   api/v1/auth/login: ✅ EXEMPT
   api/documentation: ✅ EXEMPT
   health: ✅ EXEMPT
   up: ✅ EXEMPT
🔐 Sanctum Configuration:
   Stateful Domains: localhost:8000,localhost,127.0.0.1:8000,127.0.0.1
✅ CSRF configuration test completed!
```

### Teste Manual via cURL
```bash
# Testar login sem CSRF
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email": "admin@travelmanager.com", "password": "admin123"}'
```

**Resposta esperada:** Status 200 ou 422 (não 419 CSRF mismatch)

## 📋 Rotas Isentas de CSRF

| Rota | Descrição | Status |
|------|-----------|--------|
| `api/*` | Todas as rotas de API | ✅ Isenta |
| `api/documentation*` | Documentação Swagger | ✅ Isenta |
| `health` | Health check | ✅ Isenta |
| `up` | Status da aplicação | ✅ Isenta |
| `webhooks/*` | Webhooks (futuro) | ✅ Isenta |

## 🔄 Configuração Automática

### Script de Inicialização
O `docker/startup.sh` verifica e configura automaticamente:

```bash
# Verificar configuração do middleware CSRF
echo "🔍 Verificando configuração do middleware CSRF..."
if [ -f "app/Http/Middleware/VerifyCsrfToken.php" ]; then
    echo "✅ Middleware CSRF personalizado encontrado"
    echo "🧪 Testando configuração CSRF..."
    php artisan csrf:test
else
    echo "⚠️  Middleware CSRF personalizado não encontrado"
fi
```

### Logs de Inicialização
```
🔍 Verificando configuração do middleware CSRF...
✅ Middleware CSRF personalizado encontrado
🧪 Testando configuração CSRF...
🔍 Testing CSRF Configuration...
📋 CSRF Exempt Routes:
   - api/*
   - api/documentation*
   - health
   - up
   - webhooks/*
🧪 Testing route exemptions:
   api/v1/auth/login: ✅ EXEMPT
   api/documentation: ✅ EXEMPT
   health: ✅ EXEMPT
   up: ✅ EXEMPT
🔐 Sanctum Configuration:
   Stateful Domains: localhost:8000,localhost,127.0.0.1:8000,127.0.0.1
✅ CSRF configuration test completed!
```

## 🛠️ Manutenção

### Adicionar Novas Rotas Isentas

Para adicionar novas rotas isentas de CSRF, edite o array `$except` em:

`app/Http/Middleware/VerifyCsrfToken.php`

```php
protected $except = [
    'api/*',
    'api/documentation*',
    'health',
    'up',
    'webhooks/*',
    // Adicione novas rotas aqui
    'nova-rota/*',
    'outra-rota',
];
```

### Verificar Configuração
```bash
# Verificar se middleware está ativo
docker-compose exec app php artisan route:list --middleware=csrf

# Testar configuração
docker-compose exec app php artisan csrf:test
```

## 🔍 Troubleshooting

### Problema: CSRF ainda ocorre
**Solução:**
1. Verificar se o middleware personalizado existe
2. Limpar caches: `php artisan config:clear`
3. Reiniciar containers: `docker-compose restart`

### Problema: Swagger UI não funciona
**Solução:**
1. Verificar se `api/documentation*` está nas exceções
2. Testar comando: `php artisan csrf:test`
3. Verificar logs: `docker-compose logs app`

### Problema: APIs protegidas não funcionam
**Solução:**
1. Verificar se `api/*` está nas exceções
2. Confirmar configuração do Sanctum
3. Testar com token Bearer válido

## 📚 Referências

- [Laravel CSRF Protection](https://laravel.com/docs/csrf)
- [Laravel Sanctum](https://laravel.com/docs/sanctum)
- [Swagger UI](https://swagger.io/tools/swagger-ui/)
- [Guia de Troubleshooting](troubleshooting.md)

## 🎯 Resumo

A configuração CSRF implementada:

- ✅ **Resolve** o erro "CSRF token mismatch"
- ✅ **Permite** APIs funcionarem sem CSRF
- ✅ **Mantém** segurança para rotas web
- ✅ **Funciona** automaticamente com Docker
- ✅ **É testável** via comando Artisan
- ✅ **É manutenível** e documentada

O sistema agora funciona perfeitamente com Swagger UI e APIs, mantendo a segurança adequada para aplicações web.
