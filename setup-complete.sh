#!/bin/bash

# Script completo para configurar aplicação do zero
echo "🚀 Setup Completo - Travel Manager Laravel"

# Aguardar containers estarem prontos
echo "⏳ Aguardando containers..."
sleep 10

# Executar migrations e seeders no ambiente principal
echo "📊 Configurando banco principal..."
docker exec travel-manager-app php artisan migrate --force 2>/dev/null || echo "   Migrations já executadas"
docker exec travel-manager-app php artisan db:seed --force 2>/dev/null || echo "   Seeders já executados"

# Criar banco de teste se não existir
echo "🧪 Configurando ambiente de testes..."
docker exec travel-manager-db mysql -u root -proot_password -e "CREATE DATABASE IF NOT EXISTS travel_manager_test; GRANT ALL PRIVILEGES ON travel_manager_test.* TO 'travel_user'@'%'; FLUSH PRIVILEGES;" 2>/dev/null

# Executar migrations no ambiente de teste
echo "📊 Configurando banco de testes..."
docker exec travel-manager-app php artisan migrate --env=testing --force 2>/dev/null || echo "   Migrations de teste já executadas"

# Limpar caches
echo "🧹 Limpando caches..."
docker exec travel-manager-app php artisan config:clear 2>/dev/null || true
docker exec travel-manager-app php artisan cache:clear 2>/dev/null || true

# Testar conectividade básica
echo "🔍 Testando sistema..."
docker exec travel-manager-app php artisan migrate:status > /dev/null 2>&1 && echo "✅ Banco principal OK" || echo "❌ Banco principal com problemas"
docker exec travel-manager-app php artisan migrate:status --env=testing > /dev/null 2>&1 && echo "✅ Banco de teste OK" || echo "❌ Banco de teste com problemas"

echo "✅ Setup completo!"
echo "🎯 Para executar testes: ./run-all-tests.sh"
echo "🌐 Aplicação disponível em: http://localhost:8000"