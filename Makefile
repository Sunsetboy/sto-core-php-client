.PHONY: test docker-build docker-test

test:
	./vendor/bin/phpunit

docker-build:
	docker build -t sto-core-client .

docker-test: docker-build
	docker run --rm sto-core-client
