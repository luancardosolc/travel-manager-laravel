# 🐛 Guia de Solução de Problemas

Problemas comuns e suas soluções.

## Problemas de Container

### Erro 502 Bad Gateway
**Sintomas:** Navegador mostra "502 Bad Gateway" ao acessar a aplicação.

**Soluções:**
1. Verificar se o PHP-FPM está rodando:
   ```bash
   docker-compose exec app ps aux | grep php-fpm
   ```

2. Reiniciar o container da aplicação:
   ```bash
   docker-compose restart app
   ```

3. Verificar logs da aplicação:
   ```bash
   docker-compose logs app
   ```

### Container Não Inicia
**Sintomas:** Containers falham ao iniciar ou ficam reiniciando.

**Soluções:**
1. Verificar status dos containers:
   ```bash
   docker-compose ps
   ```

2. Verificar logs de container específico:
   ```bash
   docker-compose logs app
   docker-compose logs db
   docker-compose logs webserver
   ```

3. Reconstruir containers:
   ```bash
   docker-compose down
   docker-compose up -d --build
   ```

## Problemas de Banco de Dados

### Conexão com Banco de Dados Recusada
**Sintomas:** Erro `SQLSTATE[HY000] [2002] Connection refused`.

**Soluções:**
1. Verificar se o container MySQL está rodando:
   ```bash
   docker-compose ps | grep db
   ```

2. Verificar configuração do banco de dados:
   ```bash
   docker-compose exec app cat .env | grep DB_
   ```

3. Corrigir host do banco de dados (deve ser `db`, não `127.0.0.1`):
   ```bash
   docker-compose exec app sed -i 's/DB_HOST=127.0.0.1/DB_HOST=db/' .env
   ```

4. Testar conexão com banco de dados:
   ```bash
   docker-compose exec app php artisan migrate:status
   ```

### Erros de Migração
**Sintomas:** Migração falha com "Table already exists" ou erros similares.

**Soluções:**
1. Verificar status das migrações:
   ```bash
   docker-compose exec app php artisan migrate:status
   ```

2. Resetar migrações (ATENÇÃO: Isso irá deletar todos os dados):
   ```bash
   docker-compose exec app php artisan migrate:fresh
   ```

3. Para migrações duplicadas, remover o arquivo duplicado:
   ```bash
   docker-compose exec app ls -la /var/www/html/database/migrations/
   # Remover arquivos de migração duplicados
   ```

## Problemas de Permissão

### Erros de Permissão Negada
**Sintomas:** Erros `Permission denied` ao acessar storage ou cache.

**Soluções:**
1. Corrigir permissões do storage:
   ```bash
   docker-compose exec app chown -R root:root /var/www/html/storage
   docker-compose exec app chmod -R 777 /var/www/html/storage
   ```

2. Corrigir permissões do cache bootstrap:
   ```bash
   docker-compose exec app chown -R root:root /var/www/html/bootstrap/cache
   docker-compose exec app chmod -R 777 /var/www/html/bootstrap/cache
   ```

3. Limpar caches:
   ```bash
   docker-compose exec app php artisan cache:clear
   docker-compose exec app php artisan config:clear
   docker-compose exec app php artisan view:clear
   ```

### Erros de Compilação de Views
**Sintomas:** `Failed to open stream: Permission denied` ao acessar Swagger UI.

**Soluções:**
1. Corrigir permissões (veja acima)
2. Limpar cache de views:
   ```bash
   docker-compose exec app php artisan view:clear
   ```

## Problemas de API

### Swagger UI Não Carrega
**Sintomas:** Swagger UI mostra erros ou não carrega.

**Soluções:**
1. Verificar se a rota existe:
   ```bash
   docker-compose exec app php artisan route:list | grep documentation
   ```

2. Verificar se o arquivo de documentação da API existe:
   ```bash
   docker-compose exec app ls -la /var/www/html/storage/api-docs.json
   ```

3. Verificar logs do servidor web:
   ```bash
   docker-compose logs webserver
   ```

### Endpoints da API Retornam HTML em vez de JSON
**Sintomas:** Endpoints da API retornam páginas de erro HTML em vez de respostas JSON.

**Soluções:**
1. Certificar-se de que está enviando os cabeçalhos corretos:
   ```bash
   curl -H "Accept: application/json" -H "Content-Type: application/json" http://localhost:8000/api/health
   ```

2. Verificar se as rotas da API estão configuradas corretamente:
   ```bash
   docker-compose exec app php artisan route:list
   ```

### Problemas de Autenticação
**Sintomas:** Erros 401 Unauthorized mesmo com tokens válidos.

**Soluções:**
1. Verificar se o token está formatado corretamente:
   ```
   Authorization: Bearer <seu-token>
   ```

2. Verificar se o token é válido:
   ```bash
   curl -H "Authorization: Bearer <seu-token>" http://localhost:8000/api/v1/auth/me
   ```

3. Verificar se o Sanctum está configurado corretamente:
   ```bash
   docker-compose exec app php artisan config:show sanctum
   ```

### Erro CSRF Token Mismatch
**Sintomas:** Erro "CSRF token mismatch" ao fazer login via Swagger UI ou APIs.

**Soluções:**
1. Verificar se o middleware CSRF personalizado existe:
   ```bash
   docker-compose exec app ls -la app/Http/Middleware/VerifyCsrfToken.php
   ```

2. Testar configuração CSRF:
   ```bash
   docker-compose exec app php artisan csrf:test
   ```

3. Verificar se as rotas de API estão isentas:
   ```bash
   docker-compose exec app php artisan route:list | grep api
   ```

4. Limpar caches e reiniciar:
   ```bash
   docker-compose exec app php artisan config:clear
   docker-compose exec app php artisan cache:clear
   docker-compose restart app
   ```

5. Para mais detalhes, consulte [Configuração CSRF](csrf-configuration.md)

## Problemas de Rede

### Porta Já em Uso
**Sintomas:** Erro `Port 8000 is already allocated`.

**Soluções:**
1. Verificar o que está usando a porta:
   ```bash
   sudo netstat -tlnp | grep :8000
   ```

2. Parar o serviço conflitante ou alterar a porta no `docker-compose.yml`

3. Usar uma porta diferente:
   ```bash
   # No docker-compose.yml, alterar:
   # ports:
   #   - "8000:80"
   # para:
   # ports:
   #   - "8001:80"
   ```

### Não Consegue Acessar do Host
**Sintomas:** Não consegue acessar a aplicação da sua máquina host.

**Soluções:**
1. Verificar se os containers estão rodando:
   ```bash
   docker-compose ps
   ```

2. Verificar mapeamento de portas:
   ```bash
   docker-compose port webserver 80
   ```

3. Verificar configurações de firewall na sua máquina host

## Problemas de Filas e Email

### Queue não processa jobs
**Sintomas:** Jobs ficam na fila mas não são processados.

**Soluções:**
1. Verificar se o container de fila está rodando:
   ```bash
   docker ps | grep queue
   ```

2. Verificar configuração da queue:
   ```bash
   docker exec travel-manager-app php artisan config:show queue.default
   ```

3. Configurar queue para usar Redis:
   ```bash
   docker exec travel-manager-app php setup-queue-redis.php
   ```

4. Reiniciar containers de fila:
   ```bash
   docker restart travel-manager-app travel-manager-queue
   ```

5. Processar jobs manualmente:
   ```bash
   docker exec travel-manager-queue php artisan queue:work --once
   ```

### Email não chega no Mailtrap
**Sintomas:** Jobs são processados mas emails não chegam.

**Soluções:**
1. Verificar configuração de email:
   ```bash
   docker exec travel-manager-app php artisan config:show mail
   ```

2. Verificar credenciais do Mailtrap no `.env`:
   ```bash
   docker exec travel-manager-app cat .env | grep MAIL_
   ```

3. Testar envio de email:
   ```bash
   docker exec travel-manager-app php artisan test:email-queue teste@exemplo.com
   ```

4. Verificar logs de erro:
   ```bash
   docker logs travel-manager-app --tail 50
   ```

### Container de fila não inicia
**Sintomas:** Container `travel-manager-queue` não consegue iniciar.

**Soluções:**
1. Verificar logs do container:
   ```bash
   docker logs travel-manager-queue
   ```

2. Verificar se Redis está acessível:
   ```bash
   docker exec travel-manager-queue ping redis
   ```

3. Verificar configuração do Redis:
   ```bash
   docker exec travel-manager-app php artisan config:show database.redis
   ```

4. Reconstruir container de fila:
   ```bash
   docker-compose up -d --build queue
   ```

### Problemas específicos do sistema de filas

#### Erro: "Type of App\Mail\TestEmail::$subject must not be defined"
**Sintomas:** Erro fatal ao tentar usar o Mailable TestEmail.

**Causa:** Conflito com propriedade `$subject` já existente na classe `Mailable` do Laravel.

**Solução:**
1. Renomear a propriedade no construtor:
   ```php
   public function __construct(
       public string $emailSubject = 'Teste de Email via Queue'
   ) {
       //
   }
   ```

2. Atualizar o método `envelope()`:
   ```php
   public function envelope(): Envelope
   {
       return new Envelope(
           subject: $this->emailSubject,
       );
   }
   ```

#### Erro: "Using $this when not in object context" no template Blade
**Sintomas:** Erro ao renderizar template de email.

**Causa:** Uso incorreto de `$this->id` no template Blade.

**Solução:**
1. Remover a linha problemática do template:
   ```blade
   <!-- Remover esta linha: -->
   - **Job ID**: {{ $this->id ?? 'N/A' }}
   
   <!-- Manter apenas: -->
   - **Timestamp**: {{ now()->toISOString() }}
   - **Environment**: {{ config('app.env') }}
   ```

#### Jobs processados mas emails não chegam
**Sintomas:** Logs mostram jobs sendo processados com sucesso, mas emails não chegam no Mailtrap.

**Soluções:**
1. Verificar configuração do mailer:
   ```bash
   docker exec travel-manager-app php artisan config:show mail.default
   ```

2. Verificar se está usando SMTP (não 'log'):
   ```bash
   docker exec travel-manager-app cat .env | grep MAIL_MAILER
   ```

3. Testar envio direto (sem fila):
   ```bash
   docker exec travel-manager-app php artisan tinker
   # No tinker:
   Mail::raw('Teste direto', function($msg) {
       $msg->to('teste@exemplo.com')->subject('Teste');
   });
   ```

4. Verificar logs específicos do job:
   ```bash
   docker exec travel-manager-app tail -f /var/www/html/storage/logs/laravel.log | grep TestEmailJob
   ```

## Problemas de Performance

### Tempos de Resposta Lentos
**Sintomas:** Respostas da API estão lentas.

**Soluções:**
1. Verificar uso de recursos dos containers:
   ```bash
   docker stats
   ```

2. Aumentar recursos dos containers no `docker-compose.yml`

3. Verificar performance do banco de dados:
   ```bash
   docker-compose exec db mysql -u travel_user -p travel_manager -e "SHOW PROCESSLIST;"
   ```

### Problemas de Memória
**Sintomas:** Containers ficando sem memória.

**Soluções:**
1. Verificar uso de memória:
   ```bash
   docker stats
   ```

2. Aumentar limites de memória no `docker-compose.yml`

3. Reiniciar containers:
   ```bash
   docker-compose restart
   ```

## Logs e Debug

### Visualizar Logs da Aplicação
```bash
# Logs da aplicação Laravel
docker-compose exec app tail -f /var/www/html/storage/logs/laravel.log

# Logs de todos os containers
docker-compose logs -f

# Logs de container específico
docker-compose logs -f app
docker-compose logs -f db
docker-compose logs -f webserver
```

### Habilitar Modo Debug
1. Definir `APP_DEBUG=true` no `.env`
2. Reiniciar a aplicação:
   ```bash
   docker-compose restart app
   ```

### Debug do Banco de Dados
```bash
# Conectar ao MySQL
docker-compose exec db mysql -u travel_user -p travel_manager

# Verificar status do banco de dados
docker-compose exec db mysql -u travel_user -p travel_manager -e "SHOW STATUS;"

# Verificar consultas lentas
docker-compose exec db mysql -u travel_user -p travel_manager -e "SHOW VARIABLES LIKE 'slow_query_log';"
```

## Obtendo Ajuda

### Verificar Recursos do Sistema
```bash
# Informações do sistema Docker
docker system df

# Uso de recursos dos containers
docker stats

# Recursos do sistema
free -h
df -h
```

### Resetar Tudo
Se nada mais funcionar, você pode resetar todo o ambiente:

```bash
# Parar e remover todos os containers, redes e volumes
docker-compose down -v

# Remover todas as imagens (opcional)
docker-compose down --rmi all

# Começar do zero
docker-compose up -d --build
```

### Resumo de Comandos Comuns
```bash
# Verificar status
docker-compose ps

# Visualizar logs
docker-compose logs -f app

# Reiniciar serviços
docker-compose restart

# Reconstruir e reiniciar
docker-compose up -d --build

# Acessar shell do container
docker-compose exec app bash

# Executar comandos Laravel
docker-compose exec app php artisan <comando>
```
