# 🚀 Guia de Início Rápido

Coloque a API Travel Manager funcionando em **menos de 5 minutos**!

## ✅ Pré-requisitos
- Docker e Docker Compose
- Git

## 🎯 Setup em 3 Passos

### 1. Clone o Projeto
```bash
git clone <repository-url>
cd travel-manager-laravel
```

### 2. Inicie com Docker
```bash
docker-compose up -d
```

**🚀 Isso inicia automaticamente:**
- ✅ API Laravel (PHP 8.2)
- ✅ Banco MySQL 8.0
- ✅ Redis (Cache + Filas)
- ✅ Nginx (Servidor Web)
- ✅ Migrações e Seeders
- ✅ Usuário admin padrão

### 3. Verifique se Está Funcionando
```bash
# Verificar containers
docker-compose ps

# Testar API
curl http://localhost:8000/api/health
```

## 🎉 Pronto! Agora você pode:

### 📖 Acessar a Documentação
```
http://localhost:8000/api/documentation
```

### 🔑 Fazer Login
**Usuário Admin (criado automaticamente):**
- **Email**: `admin@travelmanager.com`
- **Senha**: `admin123`

### 🧪 Testar a API
```bash
# Teste rápido
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email": "admin@travelmanager.com", "password": "admin123"}'
```

## 🆘 Problemas Comuns

### ❌ Erro de Conexão com Banco
```bash
# Corrigir host do banco
docker-compose exec app sed -i 's/DB_HOST=127.0.0.1/DB_HOST=db/' .env
docker-compose restart app
```

### ❌ Erro de Permissões
```bash
# Corrigir permissões
docker-compose exec app chmod -R 777 /var/www/html/storage
docker-compose exec app chmod -R 777 /var/www/html/bootstrap/cache
```

### ❌ Containers não iniciam
```bash
# Reconstruir tudo
docker-compose down
docker-compose up -d --build
```

## 📚 Próximos Passos

1. **[Autenticação](authentication.md)** - Login e tokens
2. **[Testar API](testing.md)** - Exemplos práticos  
3. **[Documentação da API](api-endpoints.md)** - Referência completa
4. **[Solução de Problemas](troubleshooting.md)** - Se algo der errado

## 🔧 Comandos Úteis

```bash
# Ver logs
docker-compose logs app

# Reiniciar aplicação
docker-compose restart app

# Limpar caches
docker-compose exec app php artisan cache:clear

# Executar testes
docker-compose exec app php artisan test
```
