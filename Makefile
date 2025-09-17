.PHONY: help up down build rebuild logs shell composer artisan test migrate fresh install start stop restart status clean

# Default target
help:
	@echo "Travel Manager Laravel - Docker Commands"
	@echo ""
	@echo "Available targets:"
	@echo "  help      - Show this help message"
	@echo "  up        - Start all containers"
	@echo "  down      - Stop all containers"
	@echo "  build     - Build containers"
	@echo "  rebuild   - Rebuild containers from scratch"
	@echo "  logs      - Show container logs"
	@echo "  shell     - Access app container shell"
	@echo "  composer  - Run composer install"
	@echo "  artisan   - Run artisan commands (make artisan CMD='migrate')"
	@echo "  test      - Run PHPUnit tests"
	@echo "  migrate   - Run database migrations"
	@echo "  fresh     - Fresh install with migrations and seeds"
	@echo "  install   - Complete project setup"
	@echo "  start     - Alias for up"
	@echo "  stop      - Alias for down"
	@echo "  restart   - Restart containers"
	@echo "  status    - Show container status"
	@echo "  clean     - Clean up containers, networks, and volumes"

up:
	docker-compose up -d

down:
	docker-compose down

build:
	docker-compose build

rebuild:
	docker-compose down
	docker-compose build --no-cache
	docker-compose up -d

logs:
	docker-compose logs -f

shell:
	docker-compose exec app bash

composer:
	docker-compose exec app composer install

artisan:
	docker-compose exec app php artisan $(CMD)

test:
	docker-compose exec app php artisan test

migrate:
	docker-compose exec app php artisan migrate

fresh:
	docker-compose exec app php artisan migrate:fresh --seed

install: build up composer
	@echo "Waiting for containers to be ready..."
	@sleep 10
	docker-compose exec app php artisan key:generate
	docker-compose exec app php artisan config:cache
	docker-compose exec app php artisan route:cache
	docker-compose exec app php artisan view:cache
	docker-compose exec app php artisan storage:link
	docker-compose exec app php artisan migrate --force
	@echo "Installation complete! Access the app at: http://localhost:8000"

start: up

stop: down

restart:
	docker-compose restart

status:
	docker-compose ps

clean:
	docker-compose down -v --remove-orphans
	docker system prune -f