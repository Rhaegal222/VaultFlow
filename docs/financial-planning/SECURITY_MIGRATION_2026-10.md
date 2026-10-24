# Laravel 13 / PHP 8.4 security migration — 24 October 2026

## Critical October PHP advisories
- CVE-2026-109618 and CVE-2026-109619: critical unauthenticated remote-code-execution risk affecting PHP versions below the patched release.
- Required PHP branch: 8.4; **minimum 8.4.27**, not merely 8.4.0.
- References: https://www.php.net/archive/2026.php and https://laravel.com/blog/php-critical-vulnerability-response-updates

## Changes applied to develop
- `composer.json`: `laravel/framework:^13.0`, `php:>=8.4.27 <8.5`.
- Backend Dockerfile: PHP CLI and PHP-FPM 8.4.27 images; Composer vendor stage checks platform requirements (removed `--ignore-platform-reqs`).
- Compose backend/reverb: PHP 8.4.27 CLI images; backend additionally has runtime version guard.
- Existing financial-planning service reviewed: calculations are framework-neutral, accept integer cents, and do not handle external HTTP input without upstream validation.

## Deployment blocker — NOT YET MIGRATED
The committed `composer.lock` still contains **laravel/framework v12.44.0**. `composer.json` and the lock file are currently inconsistent. Therefore **do not deploy this branch yet**. Do not use `composer install --ignore-platform-reqs`, `--no-check-all`, or a blanket vulnerability ignore to bypass the mismatch.

With a patched PHP 8.4.27 environment and Composer 2, regenerate and validate:
```bash
cd vaultflow_backend
php -v            # MUST show 8.4.27 or newer 8.4.x
composer update laravel/framework -W --no-interaction
composer validate --strict
composer audit
php artisan test
```
Commit the regenerated lockfile to `develop`, then build both backend and reverb images, run integration tests and verify installed versions inside containers. Review incompatibilities for `darkaonline/l5-swagger`, `spatie/laravel-data`, Sanctum, Reverb and other dependencies; adjust compatible constraints explicitly before locking. This dependency resolution has **not been run** in the present environment because Composer/network access is unavailable.

## Remaining environment hardening
- Production runtime must be patched; updating GitHub code does NOT patch already-running containers/servers.
- Verify container digests from the trusted official PHP registry and regularly rebuild images; image tag alone is not proof of what is currently running.
- Remove on-start `curl | php` Composer bootstrap from Compose in favor of reproducible prebuilt images.
- Keep secrets out of tracked Compose/production configuration; use environment secret injection.
- Add CI gates for lockfile consistency, `composer audit`, PHP/runtime version, tests and container builds before allowing deployment.
