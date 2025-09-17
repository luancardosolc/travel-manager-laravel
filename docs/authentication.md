# 🔐 Guia de Autenticação

Como registrar usuários, fazer login e usar a API com segurança.

## 🚀 Início Rápido

### 1. Acesse o Swagger UI
```
http://localhost:8000/api/documentation
```

### 2. Use o Usuário Admin (já criado)
- **Email**: `admin@travelmanager.com`
- **Senha**: `admin123`

### 3. Faça Login
1. Vá para `POST /api/v1/auth/login`
2. Use as credenciais acima
3. Copie o token da resposta

### 4. Autorize no Swagger
1. Clique no botão "Authorize" (🔒)
2. Digite: `Bearer <seu-token>`
3. Clique "Authorize"

## 📝 Registrar Novo Usuário

### Via Swagger UI
1. Vá para `POST /api/v1/auth/register`
2. Use este JSON:
```json
{
  "name": "João Silva",
  "email": "joao@exemplo.com",
  "password": "senha123456",
  "role": "user"
}
```

### Via cURL
```bash
curl -X POST http://localhost:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "João Silva",
    "email": "joao@exemplo.com",
    "password": "senha123456",
    "role": "user"
  }'
```

### Resposta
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

## Login de Usuário

Se você já tem uma conta, pode fazer login:

### Usando Swagger UI
1. Vá para `POST /api/v1/auth/login` na seção Authentication
2. Clique em "Try it out"
3. Use este JSON no corpo da requisição:
```json
{
  "email": "joao@exemplo.com",
  "password": "senha123"
}
```
4. Clique em "Execute"

### Usando cURL
```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "joao@exemplo.com",
    "password": "senha123"
  }'
```

## Autorização no Swagger UI

1. **Copie o token** da resposta de registro/login
2. **Clique no botão "Authorize"** (ícone de cadeado) no Swagger UI
3. **No campo "Value"**, digite: `Bearer <seu-token-aqui>`
4. **Clique em "Authorize"** e depois **"Close"**

Agora você pode testar qualquer endpoint protegido!

## 👥 Tipos de Usuário

### 🔹 Usuário Regular (`user`)
- Criar suas próprias solicitações de viagem
- Visualizar suas solicitações
- Editar suas solicitações
- Cancelar suas solicitações

### 🔹 Aprovador (`approver`)
- **Tudo que usuário regular pode fazer**
- Ver todas as solicitações de viagem
- Aprovar qualquer solicitação
- Cancelar qualquer solicitação

## 🔧 Comandos Úteis

### Ver Meus Dados
```bash
curl -X GET http://localhost:8000/api/v1/auth/me \
  -H "Authorization: Bearer <seu-token>"
```

### Logout
```bash
# Logout deste dispositivo
curl -X POST http://localhost:8000/api/v1/auth/logout \
  -H "Authorization: Bearer <seu-token>"

# Logout de todos os dispositivos
curl -X POST http://localhost:8000/api/v1/auth/logout-all \
  -H "Authorization: Bearer <seu-token>"
```

## 🔒 Segurança

- ✅ Tokens são incluídos automaticamente no Swagger UI
- ✅ Use HTTPS em produção
- ✅ Faça logout quando terminar
- ✅ Armazene tokens com segurança
