#!/usr/bin/env sh
set -eu

composer install --prefer-dist --no-interaction --no-progress
composer check
