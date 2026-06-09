#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
TARGET="${1:-all}"

run_backend() {
  echo "[backend] composer install"
  (cd "$ROOT_DIR/backend" && composer install --no-interaction --prefer-dist)

  echo "[backend] quality gates"
  (
    cd "$ROOT_DIR/backend"
    cp .env.example .env
    touch database/database.sqlite
    php artisan key:generate --ansi --force
    composer format:check
    composer analyse
    composer test
    composer audit
  )
}

run_mobile() {
  echo "[mobile] flutter pub get"
  (cd "$ROOT_DIR/mobile" && flutter pub get)

  echo "[mobile] quality gates"
  (
    cd "$ROOT_DIR/mobile"
    flutter analyze
    flutter test
    dart pub outdated --no-dev-dependencies
  )
}

case "$TARGET" in
  all)
    run_backend
    run_mobile
    ;;
  backend)
    run_backend
    ;;
  mobile)
    run_mobile
    ;;
  *)
    echo "Unknown target: $TARGET" >&2
    exit 1
    ;;
esac
