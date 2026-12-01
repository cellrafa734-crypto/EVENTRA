#!/usr/bin/env bash
set -eu

# Create only Laravel's writable runtime directories. Configure ownership and
# permissions in the hosting control panel; do not use chmod 777.
mkdir -p \
  storage/app/private \
  storage/app/public \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/testing \
  storage/framework/views \
  storage/logs \
  bootstrap/cache