.PHONY: build start stop bash test cs-check cs-fix phpstan phpstan-clear consume-email migrate

PHP_SERVICE_NAME = jobsity-php

DOCKER_EXEC = docker exec -ti $(PHP_SERVICE_NAME)

DOCKER_COMPOSE_CMD := docker compose

help:
	@echo "Targets:"
	@echo "  make start            - Builds and starts Docker containers, then runs composer install inside the PHP container."
	@echo "  make stop             - Stops Docker containers."
	@echo "  make bash             - Enters a bash shell inside the PHP container."
	@echo "  make test             - Runs PHPUnit tests inside the PHP container."
	@echo "  make cs-check         - Checks code style inside the PHP container (dry run)."
	@echo "  make cs-fix           - Fixes code style inside the PHP container."
	@echo "  make phpstan          - Runs PHPStan static analysis inside the PHP container."
	@echo "  make phpstan-clear    - Clears PHPStan result cache inside the PHP container."
	@echo "  make consume-email    - Starts the RabbitMQ email consumer inside the PHP container."
	@echo "  make migrate          - Runs database migrations inside the PHP container."
	@echo "  make migrate-fresh    - Resets and runs all database migrations inside the PHP container."
	@echo "  make seed             - Runs database seeders inside the PHP container."

env-check:
	@if [ ! -f .env ]; then \
		echo "'.env' file not found. Copying from '.env.sample'..."; \
		cp .env.sample .env; \
	fi

build: env-check
	$(DOCKER_COMPOSE_CMD) build

docker-up:
	$(DOCKER_COMPOSE_CMD) up -d

start: build docker-up
	@echo "Application started successfully at http://localhost:8080"

stop:
	$(DOCKER_COMPOSE_CMD) down

reset:
	$(DOCKER_COMPOSE_CMD) down --volumes --remove-orphans

bash:
	$(DOCKER_EXEC) bash

test:
	$(DOCKER_EXEC) composer test

cs-check:
	$(DOCKER_EXEC) composer cs:check

cs-fix:
	$(DOCKER_EXEC) composer cs:fix

phpstan:
	$(DOCKER_EXEC) composer phpstan

phpstan-clear:
	$(DOCKER_EXEC) composer phpstan:clear

consume-email:
	$(DOCKER_EXEC) php console.php consume:email

migrate:
	$(DOCKER_EXEC) php migrate.php

logs:
	$(DOCKER_COMPOSE_CMD) logs -f
