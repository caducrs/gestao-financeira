.PHONY: help setup up down logs test lint fix analyse check

help: ## Lista os comandos
	@grep -E '^[a-z]+:.*##' Makefile | sed 's/:.*## /\t/'

setup: ## Instala tudo para desenvolver sem Docker
	composer install
	npm ci && npm run build
	test -f .env || cp .env.example .env
	grep -q "^APP_KEY=base64" .env || php artisan key:generate

up: ## Sobe web, fila, agendador e banco no Docker
	docker compose up -d --build

down: ## Derruba os contêineres
	docker compose down

logs: ## Acompanha os logs
	docker compose logs -f

test: ## Roda os testes
	php artisan test

lint: ## Verifica o estilo
	vendor/bin/pint --test

fix: ## Corrige o estilo
	vendor/bin/pint

analyse: ## Análise estática
	vendor/bin/phpstan analyse --memory-limit=1G

check: lint analyse test ## Tudo que o CI verifica
