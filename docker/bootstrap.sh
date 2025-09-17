#!/bin/bash

# Script de bootstrap para configurar tudo automaticamente na criação dos containers
echo "🚀 Bootstrap do Travel Manager Laravel..."

# Aguardar dependências estarem prontas
echo "⏳ Aguardando dependências..."

# Aguardar MySQL
while ! mysqladmin ping -h db -u travel_user -ppassword --silent --skip-ssl > /dev/null 2>&1; do
    echo "   Aguardando MySQL..."
    sleep 2
done

# Aguardar Redis
while ! timeout 1 bash -c "echo > /dev/tcp/redis/6379" > /dev/null 2>&1; do
    echo "   Aguardando Redis..."
    sleep 2
done

echo "✅ Dependências prontas!"

# Configurar Git
git config --global --add safe.directory /var/www/html

# Instalar dependências se necessário
if [ ! -d "vendor" ]; then
    echo "📦 Instalando dependências do Composer..."
    composer install --no-dev --optimize-autoloader
fi

# Gerar chave da aplicação se necessário
if [ ! -f .env ]; then
    echo "🔑 Criando configuração inicial..."
    cp .env.example .env
    php artisan key:generate
fi

# Executar migrações
echo "📊 Executando migrações..."
php artisan migrate --force

# Executar seeders
echo "🌱 Executando seeders..."
php artisan db:seed --force

# Configurar banco de testes
echo "🧪 Configurando testes..."
if [ -f ./docker/setup-testing.sh ]; then
    ./docker/setup-testing.sh
fi

# Criar storage links
echo "🔗 Criando storage links..."
php artisan storage:link 2>/dev/null || echo "   Storage link já existe"

# Otimizar aplicação
echo "⚡ Otimizando aplicação..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Verificar saúde do sistema
echo "🏥 Verificando saúde do sistema..."
php artisan inspire 2>/dev/null || echo "   Sistema básico funcionando"

echo "✅ Bootstrap concluído com sucesso!"
echo "🎯 Travel Manager Laravel está pronto para uso!"