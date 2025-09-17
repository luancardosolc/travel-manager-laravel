#!/bin/bash

# Script para configurar o ambiente de testes automaticamente
echo "🧪 Configurando ambiente de testes..."

# Aguardar banco estar disponível
echo "⏳ Aguardando MySQL..."
while ! mysqladmin ping -h db -u travel_user -ppassword --silent --skip-ssl > /dev/null 2>&1; do
    echo "   Aguardando MySQL estar pronto..."
    sleep 2
done
echo "✅ MySQL conectado!"

# Criar banco de teste se não existir
echo "📦 Criando banco de teste..."
mysql -h db -u travel_user -ppassword -e "CREATE DATABASE IF NOT EXISTS travel_manager_test;" 2>/dev/null || {
    echo "   Usando root para criar banco de teste..."
    mysql -h db -u root -proot_password -e "CREATE DATABASE IF NOT EXISTS travel_manager_test;" 2>/dev/null || {
        echo "   ⚠️  Aviso: Não foi possível criar banco de teste. Tentando criar dinamicamente..."
    }
}

# Criar arquivo .env.testing se não existir
if [ ! -f .env.testing ]; then
    echo "📝 Criando arquivo .env.testing..."
    cat > .env.testing << 'EOF'
APP_NAME="Travel Manager Testing"
APP_ENV=testing
APP_KEY=base64:test_key_for_testing_environment_only
APP_DEBUG=false
APP_TIMEZONE=UTC
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=travel_manager_test
DB_USERNAME=travel_user
DB_PASSWORD=password

CACHE_STORE=array
SESSION_DRIVER=array
QUEUE_CONNECTION=sync

REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=redis_password
REDIS_PORT=6379

MAIL_MAILER=array

LOG_CHANNEL=single
LOG_LEVEL=error

BCRYPT_ROUNDS=4
EOF
    echo "✅ Arquivo .env.testing criado!"
else
    echo "✅ Arquivo .env.testing já existe"
fi

# Executar migrações para o ambiente de teste
echo "🔄 Executando migrações para teste..."
php artisan migrate --env=testing --force 2>/dev/null || {
    echo "   ⚠️  Primeira tentativa de migração falhou, criando banco e tentando novamente..."
    mysql -h db -u travel_user -ppassword -e "DROP DATABASE IF EXISTS travel_manager_test; CREATE DATABASE travel_manager_test;" 2>/dev/null || {
        mysql -h db -u root -proot_password -e "DROP DATABASE IF EXISTS travel_manager_test; CREATE DATABASE travel_manager_test;" 2>/dev/null
    }
    php artisan migrate --env=testing --force
}
echo "✅ Migrações de teste executadas!"

# Executar seeders para o ambiente de teste
echo "🌱 Executando seeders para teste..."
php artisan db:seed --env=testing --force 2>/dev/null || echo "   ⚠️  Seeders não foram executados (pode ser normal se não houver seeders)"
echo "✅ Seeders de teste executados!"

# Limpar caches de teste
echo "🧹 Limpando caches de teste..."
php artisan config:clear --env=testing 2>/dev/null || true
php artisan cache:clear --env=testing 2>/dev/null || true

# Verificar se Redis está funcionando
echo "🔍 Verificando Redis..."
php artisan tinker --execute="try { Redis::ping(); echo 'Redis OK'; } catch(Exception \$e) { echo 'Redis Error: ' . \$e->getMessage(); }" 2>/dev/null || echo "   ⚠️  Redis pode não estar disponível"

echo "✅ Ambiente de testes configurado com sucesso!"
echo "🎯 Você pode executar os testes com: composer test"