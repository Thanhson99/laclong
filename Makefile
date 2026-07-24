.PHONY: bootstrap up down logs test lint check

bootstrap:
	./scripts/bootstrap.sh

up:
	./scripts/dev.sh

down:
	docker compose down

logs:
	docker compose logs -f

test:
	./scripts/test.sh

lint:
	./scripts/lint.sh

check:
	./scripts/check.sh
