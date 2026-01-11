---
description: Dev Setup - Initialize VaultFlow development environment
---

This workflow initializes the complete VaultFlow development environment.

## 1. Start Docker Containers
// turbo
- Navigate to VaultFlow root:
  `cd C:\Users\Rhaegal222\GitHub\GitHub-Private\VaultFlow`
- Start all services:
  `docker compose up -d`
- Wait for containers to be healthy (~30s)

## 2. Backend Setup
// turbo
- Install Composer dependencies:
  `docker exec vaultflow-backend composer install`
- Generate APP_KEY (if missing):
  `docker exec vaultflow-backend php artisan key:generate`
- Run migrations:
  `docker exec vaultflow-backend php artisan migrate`

## 3. Frontend Setup
// turbo
- Navigate to frontend:
  `cd vaultflow_frontend`
- Install dependencies:
  `npm install`
- Start dev server (if not using Docker):
  `npm run dev`

## 4. Verify Services

| Service | URL | Expected |
|---------|-----|----------|
| Frontend | http://vaultflow.lvh.me:8088 | Landing Page |
| Backend API | http://api.vaultflow.lvh.me:8088 | JSON Response |
| Mailpit | http://mail.vaultflow.lvh.me:8088 | Mail UI |
| Traefik | http://traefik.lvh.me:8088 | Dashboard |

## 5. Mobile App (Optional)
- Navigate to: `cd vaultflow_app`
- Get dependencies: `flutter pub get`
- Run: `flutter run`

## Ready When
- [ ] All Docker containers running
- [ ] Frontend accessible
- [ ] Backend API responding
- [ ] Database migrations applied
