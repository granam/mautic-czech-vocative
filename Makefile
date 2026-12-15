# One test cell = one Mautic version on one PHP version, e.g. `make test MAUTIC=2.16.5 PHP=7.3`.
MAUTIC ?= 2.7.0
PHP ?= 7.0
CELL_DIR = var/mautic-$(MAUTIC)-php-$(PHP)
DOCKER_RUN = docker run --rm --user $(shell id -u):$(shell id -g) --volume "$(CURDIR)":/app --workdir /app \
	--env COMPOSER_VENDOR_DIR=$(CELL_DIR)/vendor
# Composer runs in its own image (old Debian-based PHP images can no longer install git or unzip) and resolves
# for the cell's PHP through platform.php; tests only load Mautic classes, so its runtime extensions are not needed.
COMPOSER_RUN = $(DOCKER_RUN) --env COMPOSER_HOME=/app/$(CELL_DIR)/composer-home \
	--env COMPOSER_CACHE_DIR=/app/var/composer-cache --env COMPOSER=$(CELL_DIR)/composer.json \
	--env COMPOSER_ROOT_VERSION=$(VERSION) composer:2

.PHONY: help ci install test test-all phpstan phpstan-all library library-check zip e2e e2e-2.16 shell

help:
	@echo "make ci                                   all checks on the lowest and highest supported versions"
	@echo "make test [MAUTIC=$(MAUTIC)] [PHP=$(PHP)]   PHPUnit against that Mautic on that PHP"
	@echo "make phpstan [MAUTIC=…] [PHP=…]           PHPStan against that Mautic's code"
	@echo "make library                              refresh the bundled copy of granam/czech-vocative"
	@echo "make zip                                  $(BUILD_DIR)/$(BUNDLE)-$(VERSION).zip from the working tree"
	@echo "make e2e [MAUTIC_IMAGE=…]                 real Mautic in Docker with the unpacked zip: a real email vocalized"
	@echo "make e2e-2.16                             the same on Mautic 2.16.5, which has no official image"

# Each cell gets its own composer.json copy, so its lock file pins exactly that Mautic.
$(CELL_DIR)/composer.json: composer.json
	mkdir -p $(CELL_DIR)
	cp composer.json $@
	$(COMPOSER_RUN) composer config platform.php $(PHP).99
	$(COMPOSER_RUN) composer require --dev --no-update friendsofmautic/bundle-skeleton:$(MAUTIC)

install: $(CELL_DIR)/composer.json
	$(COMPOSER_RUN) composer update --no-interaction --no-progress --quiet --ignore-platform-req='ext-*'
	$(COMPOSER_RUN) composer show mautic/core | grep --line-regexp 'versions : \* $(MAUTIC)' > /dev/null \
		|| { echo "mautic/core is not $(MAUTIC)"; exit 1; }

test: install
	$(DOCKER_RUN) php:$(PHP)-cli php $(CELL_DIR)/vendor/bin/phpunit

# PHPStan 1.12 is the last one able to check for PHP 7.1; it runs on a current PHP and only reads the cell's code.
TOOLS_DIR = var/tools
$(TOOLS_DIR)/vendor/phpstan/phpstan-mockery:
	mkdir -p $(TOOLS_DIR)
	$(DOCKER_RUN) --env COMPOSER_HOME=/tmp/composer-home --env COMPOSER_CACHE_DIR=/app/var/composer-cache \
		--env COMPOSER_VENDOR_DIR=vendor composer:2 \
		composer --working-dir=$(TOOLS_DIR) require --quiet --no-interaction phpstan/phpstan:^1.12 phpstan/phpstan-mockery:^1.1

phpstan: install $(TOOLS_DIR)/vendor/phpstan/phpstan-mockery
	$(DOCKER_RUN) php:8.3-cli php -d memory_limit=1G $(TOOLS_DIR)/vendor/bin/phpstan analyse --no-progress \
		--autoload-file=$(CELL_DIR)/vendor/autoload.php

# The bundled copy is committed, so a plain copy or a Composer install of the repository works as it is.
library: install
	$(DOCKER_RUN) php:$(PHP)-cli php bin/bundle-library.php $(CELL_DIR)/vendor CzechVocative

BUNDLE = GranamCzechVocativeBundle
VERSION = $(shell sed -n "s/^ *'version' => '\(.*\)',$$/\1/p" Config/config.php)
BUILD_DIR = var/build
LOWEST_PHP = 7.0
zip:
	bin/package.sh $(BUILD_DIR) $(VERSION)
	$(DOCKER_RUN) php:$(LOWEST_PHP)-cli sh -c \
		'find $(BUILD_DIR)/$(BUNDLE) -name "*.php" -print0 | xargs -0 -n 1 php -d display_errors=stderr -l > /dev/null'

MAUTIC_IMAGE ?= mautic/mautic:2.7-apache
e2e: zip
	MAUTIC_IMAGE=$(MAUTIC_IMAGE) e2e/run.sh $(BUILD_DIR)/$(BUNDLE) $(BUNDLE)

e2e-2.16:
	docker build --quiet --tag vocative-e2e-mautic:2.16.5 --build-arg MAUTIC_VERSION=2.16.5 \
		--build-arg MAUTIC_SHA256=5bfe89328aa82390fd6794a8d02c8e92b7b9eabd26fdf4e9f312ca4fb7d485c7 e2e
	$(MAKE) --no-print-directory e2e MAUTIC_IMAGE=vocative-e2e-mautic:2.16.5

test-all:
	$(MAKE) --no-print-directory test MAUTIC=2.7.0 PHP=7.0
	$(MAKE) --no-print-directory test MAUTIC=2.16.5 PHP=7.0
	$(MAKE) --no-print-directory test MAUTIC=2.16.5 PHP=7.3

phpstan-all:
	$(MAKE) --no-print-directory phpstan MAUTIC=2.7.0 PHP=7.0
	$(MAKE) --no-print-directory phpstan MAUTIC=2.16.5 PHP=7.3

library-check: library
	@test -z "$$(git status --porcelain CzechVocative)" \
		|| { git status --short CzechVocative; echo "CzechVocative/ differs from the library, commit 'make library'"; exit 1; }

ci: test-all phpstan-all library-check e2e e2e-2.16

shell:
	docker run --rm --interactive --tty --user $(shell id -u):$(shell id -g) --volume "$(CURDIR)":/app --workdir /app \
		--env COMPOSER_VENDOR_DIR=$(CELL_DIR)/vendor php:$(PHP)-cli bash
