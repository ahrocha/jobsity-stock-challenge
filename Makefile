.PHONY: build start stop bash test cs-check cs-fix phpstan phpstan-clear consume-email migrate

# Service name for the PHP container in your docker-compose.yaml
PHP_SERVICE_NAME = jobsity-php

# Base command to execute commands inside the PHP container
DOCKER_EXEC = docker exec -ti $(PHP_SERVICE_NAME)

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


build:
	docker-compose build

start: build
	docker-compose up -d

stop:
	docker-compose down

reset:
	docker-compose down -v --remove-orphans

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
