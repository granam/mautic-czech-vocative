# One test cell = one Mautic version on one PHP version, e.g. `make test MAUTIC=7.3.0 PHP=8.5`.
MAUTIC ?= 5.2.0
PHP ?= 8.1
CELL_DIR = var/mautic-$(MAUTIC)-php-$(PHP)
DOCKER_RUN = docker run --rm --user $(shell id -u):$(shell id -g) --volume "$(CURDIR)":/app --workdir /app \
	--env COMPOSER_VENDOR_DIR=$(CELL_DIR)/vendor
# Composer runs in its own image (old Debian-based PHP images can no longer install git or unzip) and resolves
# for the cell's PHP through platform.php; tests only load Mautic classes, so its runtime extensions are not needed.
COMPOSER_RUN = $(DOCKER_RUN) --env COMPOSER_HOME=/app/$(CELL_DIR)/composer-home \
	--env COMPOSER_CACHE_DIR=/app/var/composer-cache --env COMPOSER=$(CELL_DIR)/composer.json \
	--env COMPOSER_ROOT_VERSION=$(VERSION) composer:2

.PHONY: help ci install test test-all phpstan phpstan-all library library-check zip e2e e2e-all e2e-composer shell

help:
	@echo "make ci                                   all checks on the lowest and highest supported versions"
	@echo "make test [MAUTIC=$(MAUTIC)] [PHP=$(PHP)]   PHPUnit against that Mautic on that PHP"
	@echo "make phpstan [MAUTIC=…] [PHP=…]           PHPStan against that Mautic's code"
	@echo "make library                              refresh the bundled copy of granam/czech-vocative"
	@echo "make zip                                  $(BUILD_DIR)/$(BUNDLE)-$(VERSION).zip from the working tree"
	@echo "make e2e [MAUTIC_IMAGE=…]                 real Mautic in Docker with the unpacked zip: a real email vocalized"
	@echo "make e2e-all                              the same on Mautic 5.2, 6 and 7"
	@echo "make e2e-composer                         the same with the plugin installed and removed by Composer"

# Each cell gets its own composer.json copy, so its lock file pins exactly that Mautic.
$(CELL_DIR)/composer.json: composer.json
	mkdir -p $(CELL_DIR)
	cp composer.json $@
	$(COMPOSER_RUN) composer config platform.php $(PHP).99
	$(COMPOSER_RUN) composer require --no-update mautic/core-lib:$(MAUTIC)

install: $(CELL_DIR)/composer.json
	$(COMPOSER_RUN) composer update --no-interaction --no-progress --quiet --ignore-platform-req='ext-*'
	$(COMPOSER_RUN) composer show mautic/core-lib | grep --line-regexp 'versions : \* $(MAUTIC)' > /dev/null \
		|| { echo "mautic/core-lib is not $(MAUTIC)"; exit 1; }

test: install
	$(DOCKER_RUN) php:$(PHP)-cli php $(CELL_DIR)/vendor/bin/phpunit

# PHPStan runs on a current PHP and only reads the cell's code.
TOOLS_DIR = var/tools
$(TOOLS_DIR)/vendor/phpstan/phpstan-mockery:
	mkdir -p $(TOOLS_DIR)
	$(DOCKER_RUN) --env COMPOSER_HOME=/tmp/composer-home --env COMPOSER_CACHE_DIR=/app/var/composer-cache \
		--env COMPOSER_VENDOR_DIR=vendor composer:2 \
		composer --working-dir=$(TOOLS_DIR) require --quiet --no-interaction phpstan/phpstan:^2.1 phpstan/phpstan-mockery:^2.0

phpstan: install $(TOOLS_DIR)/vendor/phpstan/phpstan-mockery
	$(DOCKER_RUN) php:8.5-cli php -d memory_limit=1G $(TOOLS_DIR)/vendor/bin/phpstan analyse --no-progress \
		--autoload-file=bin/phpstan-autoload.php

# The bundled copy is committed, so a plain copy or a Composer install of the repository works as it is.
library: install
	$(DOCKER_RUN) php:$(PHP)-cli php bin/bundle-library.php $(CELL_DIR)/vendor CzechVocative

BUNDLE = GranamCzechVocativeBundle
VERSION = $(shell sed -n "s/^ *'version' => '\(.*\)',$$/\1/p" Config/config.php)
BUILD_DIR = var/build
LOWEST_PHP = 8.1
zip:
	bin/package.sh $(BUILD_DIR) $(VERSION)
	$(DOCKER_RUN) php:$(LOWEST_PHP)-cli sh -c \
		'find $(BUILD_DIR)/$(BUNDLE) -name "*.php" -print0 | xargs -0 -n 1 php -d display_errors=stderr -l > /dev/null'

MAUTIC_IMAGE ?= mautic/mautic:5.2.12-apache
e2e: zip
	MAUTIC_IMAGE=$(MAUTIC_IMAGE) INSTALL=$(INSTALL) e2e/run.sh $(BUILD_DIR)/$(BUNDLE) $(BUNDLE)

e2e-all:
	$(MAKE) --no-print-directory e2e MAUTIC_IMAGE=mautic/mautic:5.2.0-apache
	$(MAKE) --no-print-directory e2e MAUTIC_IMAGE=mautic/mautic:6.0.10-apache
	$(MAKE) --no-print-directory e2e MAUTIC_IMAGE=mautic/mautic:7.2.4-apache

e2e-composer:
	$(MAKE) --no-print-directory e2e INSTALL=composer MAUTIC_IMAGE=mautic/mautic:5.2.12-apache
	$(MAKE) --no-print-directory e2e INSTALL=composer MAUTIC_IMAGE=mautic/mautic:7.2.4-apache

test-all:
	$(MAKE) --no-print-directory test MAUTIC=5.2.0 PHP=8.1
	$(MAKE) --no-print-directory test MAUTIC=5.2.12 PHP=8.3
	$(MAKE) --no-print-directory test MAUTIC=6.0.10 PHP=8.1
	$(MAKE) --no-print-directory test MAUTIC=6.0.10 PHP=8.3
	$(MAKE) --no-print-directory test MAUTIC=7.0.2 PHP=8.2
	$(MAKE) --no-print-directory test MAUTIC=7.3.0 PHP=8.5

phpstan-all:
	$(MAKE) --no-print-directory phpstan MAUTIC=5.2.0 PHP=8.1
	$(MAKE) --no-print-directory phpstan MAUTIC=6.0.10 PHP=8.3
	$(MAKE) --no-print-directory phpstan MAUTIC=7.3.0 PHP=8.5

library-check: library
	@test -z "$$(git status --porcelain CzechVocative)" \
		|| { git status --short CzechVocative; echo "CzechVocative/ differs from the library, commit 'make library'"; exit 1; }

ci: test-all phpstan-all library-check e2e-all e2e-composer

shell:
	docker run --rm --interactive --tty --user $(shell id -u):$(shell id -g) --volume "$(CURDIR)":/app --workdir /app \
		--env COMPOSER_VENDOR_DIR=$(CELL_DIR)/vendor php:$(PHP)-cli bash
