#!/bin/bash

# Script de inicialização para garantir que tudo funcione automaticamente
echo "🚀 Iniciando Travel Manager Laravel..."

# Configurar Git safe directory para evitar warnings
echo "🔧 Configurando Git..."
git config --global --add safe.directory /var/www/html
echo "✅ Git configurado!"

# Configurar Redis automaticamente se não estiver configurado
echo "🔧 Configurando Redis..."
if [ ! -f .env ]; then
    echo "   Criando arquivo .env com configurações Redis..."
    cat > .env << EOF
APP_NAME="Travel Manager"
APP_ENV=local
APP_KEY=base64:$(php artisan key:generate --show)
APP_DEBUG=true
APP_TIMEZONE=UTC
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=travel_manager
DB_USERNAME=travel_user
DB_PASSWORD=password

# Redis Configuration
SESSION_DRIVER=redis
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

QUEUE_CONNECTION=redis
CACHE_STORE=redis
CACHE_PREFIX=

REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=redis_password
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="Travel Manager"

# Sanctum Configuration for stateful API authentication
SANCTUM_STATEFUL_DOMAINS=localhost:8000,localhost,127.0.0.1:8000,127.0.0.1

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=debug
EOF
    echo "✅ Arquivo .env criado com configurações Redis!"
else
    echo "✅ Arquivo .env já existe"
fi

# Aguardar o banco de dados estar pronto
echo "⏳ Aguardando banco de dados..."
while ! mysqladmin ping -h db -u travel_user -ppassword --silent --skip-ssl > /dev/null 2>&1; do
    echo "   Aguardando MySQL..."
    sleep 2
done
echo "✅ Banco de dados conectado!"

# Aguardar Redis estar pronto
echo "⏳ Aguardando Redis..."
while ! php artisan tinker --execute="Redis::ping()" > /dev/null 2>&1; do
    echo "   Aguardando Redis..."
    sleep 2
done
echo "✅ Redis conectado!"

# Executar migrações se necessário
echo "📦 Verificando migrações..."
php artisan migrate --force

# Executar seeders se necessário
echo "🌱 Verificando seeders..."
php artisan db:seed --force

# Configurar ambiente de testes
echo "🧪 Configurando ambiente de testes..."
if [ -f ./docker/setup-testing.sh ]; then
    ./docker/setup-testing.sh
else
    echo "   ⚠️  Script de setup de testes não encontrado, configurando manualmente..."
    mysql -h db -u travel_user -ppassword -e "CREATE DATABASE IF NOT EXISTS travel_manager_test;" 2>/dev/null || echo "   Banco de teste será criado quando necessário"
    php artisan migrate --env=testing --force 2>/dev/null || echo "   Migrações de teste serão executadas quando necessário"
fi

# Garantir configuração do Sanctum para domínios stateful
echo "🔐 Verificando configuração do Sanctum..."
if ! grep -q "SANCTUM_STATEFUL_DOMAINS" .env; then
    echo "   Adicionando configuração SANCTUM_STATEFUL_DOMAINS..."
    echo "" >> .env
    echo "# Sanctum Configuration for stateful API authentication" >> .env
    echo "SANCTUM_STATEFUL_DOMAINS=localhost:8000,localhost,127.0.0.1:8000,127.0.0.1" >> .env
    echo "✅ Configuração do Sanctum adicionada!"
else
    echo "✅ Configuração do Sanctum já presente"
fi

# Configurar CSRF para APIs (fix para Swagger UI)
echo "🔧 Configurando CSRF para APIs..."
if ! grep -q "CSRF_EXEMPT_ROUTES" .env; then
    echo "   Adicionando configuração CSRF_EXEMPT_ROUTES..."
    echo "" >> .env
    echo "# CSRF Configuration for API routes" >> .env
    echo "CSRF_EXEMPT_ROUTES=api/*,api/documentation*,health,up" >> .env
    echo "✅ Configuração CSRF adicionada!"
else
    echo "✅ Configuração CSRF já presente"
fi

# Verificar configuração do middleware CSRF
echo "🔍 Verificando configuração do middleware CSRF..."
if [ -f "app/Http/Middleware/VerifyCsrfToken.php" ]; then
    echo "✅ Middleware CSRF personalizado encontrado"
    echo "🧪 Testando configuração CSRF..."
    php artisan csrf:test
else
    echo "⚠️  Middleware CSRF personalizado não encontrado"
fi

# Limpar caches
echo "🧹 Limpando caches..."
php artisan config:clear
php artisan cache:clear
php artisan view:clear

# Verificar configuração da fila
echo "🔍 Verificando configuração da fila..."
QUEUE_DRIVER=$(php artisan config:show queue.default)
echo "   Queue Driver: $QUEUE_DRIVER"

if [ "$QUEUE_DRIVER" = "redis" ]; then
    echo "✅ Queue driver configurado para Redis"
else
    echo "⚠️  Aviso: Queue driver não está configurado para Redis"
fi

# Verificar configuração de cache
echo "🔍 Verificando configuração de cache..."
CACHE_DRIVER=$(php artisan config:show cache.default)
echo "   Cache Driver: $CACHE_DRIVER"

if [ "$CACHE_DRIVER" = "redis" ]; then
    echo "✅ Cache driver configurado para Redis"
else
    echo "⚠️  Aviso: Cache driver não está configurado para Redis"
fi

# Verificar configuração de sessão
echo "🔍 Verificando configuração de sessão..."
SESSION_DRIVER=$(php artisan config:show session.driver)
echo "   Session Driver: $SESSION_DRIVER"

if [ "$SESSION_DRIVER" = "redis" ]; then
    echo "✅ Session driver configurado para Redis"
else
    echo "⚠️  Aviso: Session driver não está configurado para Redis"
fi

# Verificar configuração de email
echo "📧 Verificando configuração de email..."
MAIL_DRIVER=$(php artisan config:show mail.default)
echo "   Mail Driver: $MAIL_DRIVER"

if [ "$MAIL_DRIVER" = "smtp" ]; then
    echo "✅ Mail driver configurado para SMTP"
else
    echo "⚠️  Aviso: Mail driver não está configurado para SMTP"
fi

echo "✅ Inicialização concluída!"
echo "🎯 Sistema pronto para uso!"

# Verificar se é o container de fila (baseado no comando ou variável de ambiente)
if [ "$SERVICE_NAME" = "queue" ] || [ "$1" = "queue" ]; then
    echo "🔄 Iniciando queue worker..."
    php artisan queue:work --verbose --tries=3 --timeout=90
else
    echo "🌐 Iniciando aplicação web..."
    echo "✅ Startup concluído - aplicação pronta!"
    # Manter o container rodando (o supervisor vai gerenciar os processos)
    tail -f /dev/null
fi
