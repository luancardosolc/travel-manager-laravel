# 🚀 API Travel Manager

Sistema completo para gerenciar solicitações de viagens corporativas com API REST, autenticação segura e documentação interativa.

## 📚 Documentação

- [🚀 Guia de Início Rápido](docs/quick-start.md) - Coloque a aplicação funcionando em minutos
- [🔐 Guia de Autenticação](docs/authentication.md) - Registro de usuários, login e autorização
- [📖 Documentação da API](docs/api-endpoints.md) - Referência completa da API
- [🧪 Guia de Testes](docs/testing.md) - Como testar os endpoints da API
- [🐛 Solução de Problemas](docs/troubleshooting.md) - Problemas comuns e soluções
- [🏗️ Arquitetura](docs/architecture.md) - Detalhes técnicos e estrutura do projeto
- [🔐 Configuração CSRF](docs/csrf-configuration.md) - Configuração CSRF para APIs e Swagger UI

## 🎯 Visão Geral

Esta aplicação fornece uma API REST completa para gerenciar solicitações de viagens corporativas com:

- **Autenticação de Usuários** via Laravel Sanctum
- **Controle de Acesso Baseado em Funções** (usuário, aprovador)
- **Gerenciamento de Solicitações de Viagem** (operações CRUD)
- **Fluxo de Aprovação** com regras de negócio
- **Documentação Interativa da API** via Swagger UI
- **Ambiente de Desenvolvimento Baseado em Docker**

## ⚡ Início Rápido

```bash
# 1. Clone o projeto
git clone <repository-url>
cd travel-manager-laravel

# 2. Inicie a aplicação
docker-compose up -d

# 3. Acesse a documentação
# http://localhost:8000/api/documentation
```

**🎯 Em 3 passos você terá:**
- ✅ API funcionando
- ✅ Documentação interativa
- ✅ Usuário admin criado automaticamente

### 🔑 Credenciais de Teste

**Usuário Admin (criado automaticamente):**
- **Email**: `admin@travelmanager.com`
- **Senha**: `admin123`
- **Função**: `admin`

> ⚠️ **Apenas para desenvolvimento!** Altere em produção.

### 📖 Próximos Passos

1. **[Guia de Início Rápido](docs/quick-start.md)** - Setup completo
2. **[Autenticação](docs/authentication.md)** - Login e tokens
3. **[Testar API](docs/testing.md)** - Exemplos práticos
4. **[Documentação da API](docs/api-endpoints.md)** - Referência completa

## 📄 Licença

Este projeto é um software de código aberto licenciado sob a [licença MIT](https://opensource.org/licenses/MIT).

---

**Boa programação! 🎉**
