---
description: Health & Sanity Check - Verifies System Vital Signs (DB, Redis, Backend)
---

This workflow performs a comprehensive health check of the VaultFlow system.

## 1. Verify Environment Configuration

- Check if `.env` exists in VaultFlow root
- Check if `VITE_ALLOWED_HOST` is set in frontend env
- Check if `APP_KEY` is set in backend env

## 2. Docker Containers Status
// turbo
- Check all containers:
  `docker compose ps`
- Expected: `frontend`, `backend`, `pgsql`, `redis`, `reverb`, `mailpit`

## 3. Database Connectivity
// turbo
- Run migration status:
  `docker exec vaultflow-backend php artisan migrate:status`
- If connection fails, check `DB_HOST`, `DB_PORT` in `.env`

## 4. Redis Connectivity
// turbo
- Clear cache to verify:
  `docker exec vaultflow-backend php artisan cache:clear`
- If fails: Check `REDIS_HOST` in `.env`

## 5. Backend API
// turbo
- Check system version endpoint:
  `curl http://api.vaultflow.lvh.me:8088/api/v1/system/version`
- Expected: JSON with `version` field

## 6. Frontend Accessibility
- Access: `http://vaultflow.lvh.me:8088`
- Expected: Landing page or LandingGate loads

## Fix Recommendations
- **Database fails**: Check `DB_HOST=pgsql`, restart container
- **Redis fails**: Check `REDIS_HOST=redis`, restart container
- **Backend fails**: Run `docker logs vaultflow-backend`
- **Frontend fails**: Run `docker logs vaultflow-frontend`
